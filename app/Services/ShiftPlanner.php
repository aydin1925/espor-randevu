<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Models\Setting;
use App\Models\ShiftAssignment;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\ShiftSchedulePublished;
use Illuminate\Support\Facades\DB;

/**
 * Haftalik nobet cizelgesini ureten servis.
 *
 * Girdi: personelin o hafta icin bildirdigi bos saatler.
 * Cikti: hangi saatte merkezden kimin sorumlu oldugu.
 *
 * Merkezde calisan herkes ogrenci; kimse her saat musait degil. Bu
 * yuzden cizelge "kim ne zaman gelecek" degil, "su saatte acmaktan
 * kim sorumlu" sorusunu cevapliyor. Sorumlusu olmayan saat randevuya
 * kapali kaliyor.
 */
class ShiftPlanner
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * Haftanin cizelgesini uretir ve haftayi TASLAK durumuna alir.
     *
     * Var olan atamalar silinip yeniden yaziliyor: uretim saf bir
     * fonksiyon, ayni girdiden ayni cikti. Ustune eklemeye calissaydi
     * ikinci calistirma ilkinin hatalarini da tasirdi.
     *
     * @return array{assigned: int, uncovered: array<int, array{date: string, hour: int}>, load: array<int, int>}
     */
    public function generate(WorkWeek $week): array
    {
        if ($week->isPublished()) {
            throw new \RuntimeException('Yayınlanmış bir hafta yeniden üretilemez.');
        }

        $free = $this->freeStaffByHour($week);
        $slots = $this->slotsToCover($week, $free);

        $minStaff = max(1, (int) Setting::get('min_staff_per_hour', 1));

        /** @var array<int, int> $load kullanici => o ana kadar atanan saat */
        $load = [];

        foreach ($free as $hours) {
            foreach ($hours as $userIds) {
                foreach ($userIds as $userId) {
                    $load[$userId] ??= 0;
                }
            }
        }

        /** @var array<int, array<string, true>> $taken kullanici => "tarih saat" */
        $taken = [];

        $rows = [];
        $uncovered = [];

        foreach ($slots as $slot) {
            $candidates = $free[$slot['date']][$slot['hour']] ?? [];

            if ($candidates === []) {
                $uncovered[] = $slot;

                continue;
            }

            $need = min($minStaff, count($candidates));

            for ($i = 0; $i < $need; $i++) {
                $picked = $this->pick($candidates, $load, $taken, $slot);

                $candidates = array_values(array_filter(
                    $candidates,
                    fn (int $id): bool => $id !== $picked,
                ));

                $load[$picked]++;
                $taken[$picked][$slot['date'].' '.$slot['hour']] = true;

                $rows[] = [
                    'work_week_id' => $week->id,
                    'user_id' => $picked,
                    'date' => $slot['date'],
                    'hour' => $slot['hour'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::transaction(function () use ($week, $rows): void {
            $week->assignments()->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                ShiftAssignment::insert($chunk);
            }

            $week->update([
                'status' => WorkWeekStatus::Draft,
                'generated_at' => now(),
            ]);
        });

        return [
            'assigned' => count($rows),
            'uncovered' => $uncovered,
            'load' => $load,
        ];
    }

    /**
     * Taslagi yayina alir ve nobeti olan herkese bildirim gonderir.
     *
     * Yayinlandigi anda cizelge randevu saatlerini daraltmaya basliyor
     * - taslakken daraltmiyor. Taslak bir cizelgenin ogrenciyi
     * etkilemesi, yoneticinin bakmadigi bir seyin merkezi kapatmasi
     * demek olurdu.
     */
    public function publish(WorkWeek $week, User $actor): void
    {
        if ($week->status !== WorkWeekStatus::Draft) {
            throw new \RuntimeException('Yalnızca taslak durumdaki hafta yayınlanabilir.');
        }

        $week->update([
            'status' => WorkWeekStatus::Published,
            'published_at' => now(),
            'published_by' => $actor->id,
        ]);

        $this->logger->log(
            action: 'schedule.published',
            subject: $week,
            description: sprintf(
                '%s haftasinin nobet cizelgesi yayinlandi (%d saat).',
                $week->starts_on->format('d.m.Y'),
                $week->assignments()->count(),
            ),
            actor: $actor,
        );

        $this->notifyAssignees($week);
    }

    /** Nobeti olan her kisiye KENDI saatlerini iceren tek bir bildirim. */
    private function notifyAssignees(WorkWeek $week): void
    {
        $week->load('assignments.user');

        $byUser = $week->assignments->groupBy('user_id');

        foreach ($byUser as $assignments) {
            $user = $assignments->first()->user;

            if (! $user) {
                continue;
            }

            $user->notify(new ShiftSchedulePublished($week, $assignments->sortBy(['date', 'hour'])->values()));
        }
    }

    // ------------------------------------------------------------ girdiler

    /**
     * Hafta icin bildirilen bos saatler: [tarih][saat] => [kullanici id].
     *
     * Askiya alinmis personel disarida: hesabi kapali birine nobet
     * yazmak, o saatin kapali olmasindan daha kotu - dolu gorunur ama
     * kimse gelmez.
     *
     * @return array<string, array<int, array<int, int>>>
     */
    private function freeStaffByHour(WorkWeek $week): array
    {
        $staffIds = User::query()
            ->whereIn('role', array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => $role->isStaff()),
            ))
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $rows = StaffAvailability::query()
            ->where('work_week_id', $week->id)
            ->whereIn('user_id', $staffIds)
            ->get(['user_id', 'date', 'hour']);

        $free = [];

        foreach ($rows as $row) {
            $free[$row->date->toDateString()][$row->hour][] = $row->user_id;
        }

        return $free;
    }

    /**
     * Doldurulacak saatler, EN KIT OLANDAN baslayarak.
     *
     * Sira burada belirleniyor ve isin can alici yeri burasi. Haftayi
     * pazartesiden pazara yuruyup her saati "o ana kadar en az nobeti
     * olana" verseydik soyle olurdu: pazartesi 14:00'te uc kisi bos,
     * birini sectik. Persembe 09:00'a geldigimizde o saatte YALNIZCA
     * o kisi bos - ama zaten yuklenmis. Yine de vermek zorundayiz,
     * baska aday yok.
     *
     * Mecburi saatleri basa almak bunu cozuyor: once secenegi olmayan
     * saatler dagitiliyor, yukleri sayiliyor, sonra esnek saatler
     * kalan bosluklari dengeleyecek sekilde yerlesiyor. Ayni cizelge,
     * cok daha dengeli dagilim - tek fark hangi sirayla yurundugu.
     *
     * @param  array<string, array<int, array<int, int>>>  $free
     * @return array<int, array{date: string, hour: int}>
     */
    private function slotsToCover(WorkWeek $week, array $free): array
    {
        $slots = [];

        foreach ($week->dates() as $date) {
            // Taban saatler: cizelgenin KENDISI hesaba katilmadan,
            // salter + haftalik kural + kapanislar.
            foreach ($this->availability->baseOpenHours($date) as $hour) {
                $slots[] = [
                    'date' => $date,
                    'hour' => $hour,
                    'options' => count($free[$date][$hour] ?? []),
                ];
            }
        }

        usort($slots, function (array $a, array $b): int {
            return [$a['options'], $a['date'], $a['hour']]
                <=> [$b['options'], $b['date'], $b['hour']];
        });

        return array_map(
            fn (array $slot): array => ['date' => $slot['date'], 'hour' => $slot['hour']],
            $slots,
        );
    }

    /**
     * Adaylar arasindan sorumluyu secer.
     *
     * Sirasiyla: (1) en az nobeti olan, (2) bitisik saati zaten almis
     * olan, (3) id. Ikinci kural olmasa kisi kampuse 10:00 icin bir,
     * 15:00 icin bir daha gelmek zorunda kalirdi; ayni toplam saat,
     * iki kat yol. Ucuncusu yalnizca sonucu belirli kilmak icin -
     * ayni girdiden her seferinde ayni cizelge ciksin.
     *
     * @param  array<int, int>  $candidates
     * @param  array<int, int>  $load
     * @param  array<int, array<string, true>>  $taken
     * @param  array{date: string, hour: int}  $slot
     */
    private function pick(array $candidates, array $load, array $taken, array $slot): int
    {
        $best = null;
        $bestKey = null;

        foreach ($candidates as $id) {
            $adjacent = isset($taken[$id][$slot['date'].' '.($slot['hour'] - 1)])
                || isset($taken[$id][$slot['date'].' '.($slot['hour'] + 1)]);

            $key = [$load[$id] ?? 0, $adjacent ? 0 : 1, $id];

            if ($bestKey === null || $key < $bestKey) {
                $best = $id;
                $bestKey = $key;
            }
        }

        return (int) $best;
    }
}
