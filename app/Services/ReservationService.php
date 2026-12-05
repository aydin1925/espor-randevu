<?php

namespace App\Services;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Exceptions\ReservationException;
use App\Jobs\SendTelegramMessage;
use App\Models\Device;
use App\Models\Reservation;
use App\Models\ReservationPerson;
use App\Models\ReservationSlot;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ReservationApproved;
use App\Notifications\ReservationCancelledByCenter;
use App\Notifications\ReservationExpired;
use App\Notifications\ReservationRejected;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Randevu talebinin tum is kurallari burada.
 * Controller ve Livewire bilesenleri bu kurallari tekrar etmez.
 */
class ReservationService
{
    public function __construct(
        private readonly AvailabilityService $availability,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ReservationException
     */
    public function create(User $user, array $data): Reservation
    {
        $startsAt = CarbonImmutable::parse($data['starts_at']);
        $endsAt = CarbonImmutable::parse($data['ends_at']);

        $type = $data['device_type'] instanceof DeviceType
            ? $data['device_type']
            : DeviceType::from($data['device_type']);

        $deviceCount = (int) ($data['device_count'] ?? 1);
        $personCount = (int) ($data['person_count'] ?? 1);
        $people = $data['people'] ?? [];

        // Ana salter ILK kontrol: kapaliysa saatin, surenin, kotanin
        // hicbir onemi yok ve ogrenciye dogru sebebi soylemek gerekiyor.
        $this->assertCenterAcceptingRequests();

        $this->assertValidRange($startsAt, $endsAt);

        $slots = $this->availability->expandRange($startsAt, $endsAt);

        $this->assertCenterOpen($slots);
        $this->assertPeopleConsistent($personCount, $people);
        $this->assertWithinQuota($user, $slots);

        $reservation = DB::transaction(function () use (
            $user, $startsAt, $endsAt, $type, $deviceCount, $personCount, $people, $slots, $data
        ): Reservation {
            $assigned = $this->assignDevices($slots, $type, $deviceCount, $personCount);

            $reservation = Reservation::create([
                'user_id' => $user->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'device_type' => $type,
                'device_count' => $deviceCount,
                'person_count' => $personCount,
                'status' => ReservationStatus::Pending,
                'student_note' => $data['student_note'] ?? null,
                // Onayin HANGI metne verildigini sakliyoruz. Kural metni
                // degisirse eski onay yeni metni kapsamaz.
                'rules_version' => $data['rules_version'] ?? null,
                'expires_at' => now()->addHours((int) Setting::get('pending_expire_hours', 12)),
            ]);

            $this->writeSlots($reservation, $assigned, $slots);

            foreach ($people as $person) {
                ReservationPerson::create([
                    'reservation_id' => $reservation->id,
                    'first_name' => $person['first_name'],
                    'last_name' => $person['last_name'],
                    'department' => $person['department'] ?? null,
                    'student_no' => $person['student_no'] ?? null,
                    'phone' => $person['phone'] ?? null,
                    'is_external' => (bool) ($person['is_external'] ?? false),
                ]);
            }

            $this->logger->log(
                action: 'reservation.created',
                subject: $reservation,
                description: sprintf(
                    '%s - %s arasi %d adet %s talebi olusturuldu (%d kisi).',
                    $startsAt->format('d.m.Y H:i'),
                    $endsAt->format('d.m.Y H:i'),
                    $deviceCount,
                    $type->label(),
                    $personCount,
                ),
                meta: [
                    'devices' => $assigned->pluck('code')->all(),
                    'hours' => count($slots),
                ],
                actor: $user,
            );

            return $reservation->load(['slots.device', 'people']);
        });

        // Bildirim transaction'in DISINDA. Icinde olsaydi iki sorun olurdu:
        // 1) Telegram yavaslarsa veritabani kilidi o sure boyunca acik kalirdi
        // 2) Kuyruk isi, randevu henuz commit edilmeden calismaya baslayabilirdi
        $this->notifyStaffOfNewRequest($reservation, $user);

        return $reservation;
    }

    private function notifyStaffOfNewRequest(Reservation $reservation, User $user): void
    {
        $devices = $reservation->slots->pluck('device.code')->unique()->sort()->implode(', ');

        SendTelegramMessage::dispatch(sprintf(
            "<b>Yeni randevu talebi</b>\n".
            "#%d · %s\n".
            "%s – %s\n".
            "%d × %s%s\n".
            "%d kişi\n\n".
            '%s',
            $reservation->id,
            $user->name,
            $reservation->starts_at->format('d.m.Y H:i'),
            $reservation->ends_at->format('H:i'),
            $reservation->device_count,
            $reservation->device_type->label(),
            $devices !== '' ? ' ('.$devices.')' : '',
            $reservation->person_count,
            route('panel.reservations.index'),
        ));
    }

    /**
     * Bos cihazlardan gerekli sayida secer.
     * Cihazi ogrenci degil sistem secer: hem cakisma azalir,
     * hem cihaz bozulunca randevu baska cihaza kaydirilabilir.
     *
     * @param  array<int, array{date: string, hour: int}>  $slots
     * @return Collection<int, Device>
     */
    private function assignDevices(array $slots, DeviceType $type, int $deviceCount, int $personCount): Collection
    {
        $free = $this->availability->freeDevicesFor($slots, $type);

        if ($free->count() < $deviceCount) {
            throw ReservationException::notEnoughDevices($deviceCount, $free->count());
        }

        $assigned = $free->take($deviceCount);
        $capacity = (int) $assigned->sum('capacity');

        if ($capacity < $personCount) {
            throw ReservationException::capacityExceeded($capacity, $personCount);
        }

        return $assigned;
    }

    /**
     * Doluluk defterine yazar.
     * Eszamanli bir talep ayni saati az once kaptiysa veritabani
     * UNIQUE kisiti devreye girer; teknik hatayi anlamli mesaja cevirir.
     *
     * @param  Collection<int, Device>  $devices
     * @param  array<int, array{date: string, hour: int}>  $slots
     */
    private function writeSlots(Reservation $reservation, Collection $devices, array $slots): void
    {
        try {
            foreach ($devices as $device) {
                foreach ($slots as $slot) {
                    ReservationSlot::create([
                        'reservation_id' => $reservation->id,
                        'device_id' => $device->id,
                        'date' => $slot['date'],
                        'hour' => $slot['hour'],
                    ]);
                }
            }
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                throw ReservationException::slotJustTaken();
            }

            throw $exception;
        }
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23000';
    }

    private function assertValidRange(CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        $wholeHours = $startsAt->minute === 0 && $startsAt->second === 0
            && $endsAt->minute === 0 && $endsAt->second === 0;

        if (! $wholeHours) {
            throw ReservationException::notWholeHours();
        }

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ReservationException::endBeforeStart();
        }

        if ($startsAt->lessThanOrEqualTo(now())) {
            throw ReservationException::inThePast();
        }

        $hours = (int) $startsAt->diffInHours($endsAt);
        $min = (int) Setting::get('min_reservation_hours', 1);
        $max = (int) Setting::get('max_reservation_hours', 6);

        if ($hours < $min) {
            throw ReservationException::tooShort($min);
        }

        if ($hours > $max) {
            throw ReservationException::tooLong($max);
        }
    }

    private function assertCenterAcceptingRequests(): void
    {
        if (! $this->availability->centerIsOpen()) {
            throw ReservationException::centerNotAcceptingRequests();
        }
    }

    /** @param  array<int, array{date: string, hour: int}>  $slots */
    private function assertCenterOpen(array $slots): void
    {
        foreach ($slots as $slot) {
            if (! $this->availability->isOpen($slot['date'], $slot['hour'])) {
                throw ReservationException::centerClosed($slot['date'], $slot['hour']);
            }
        }
    }

    /** @param  array<int, array<string, mixed>>  $people */
    private function assertPeopleConsistent(int $personCount, array $people): void
    {
        $expected = max(0, $personCount - 1);

        if (count($people) !== $expected) {
            throw ReservationException::peopleCountMismatch($expected);
        }
    }

    /**
     * Gunluk kota, talebi acan ogrencinin SAAT sayisi uzerinden hesaplanir
     * (cihaz-saat degil): 3 saatlik 5 cihazlik bir randevu 3 saat sayilir.
     * Ayarin etiketi de "gunluk en fazla saat" oldugu icin bu tutarli.
     *
     * @param  array<int, array{date: string, hour: int}>  $slots
     */
    private function assertWithinQuota(User $user, array $slots): void
    {
        $quota = (int) Setting::get('daily_quota_hours', 24);

        $hoursByDate = [];

        foreach ($slots as $slot) {
            $hoursByDate[$slot['date']][$slot['hour']] = true;
        }

        $activeStatuses = [];

        foreach (ReservationStatus::cases() as $status) {
            if ($status->holdsSlots()) {
                $activeStatuses[] = $status->value;
            }
        }

        foreach ($hoursByDate as $date => $hours) {
            $used = ReservationSlot::query()
                ->whereDate('date', $date)
                ->whereHas('reservation', function ($query) use ($user, $activeStatuses): void {
                    $query->where('user_id', $user->id)
                        ->whereIn('status', $activeStatuses);
                })
                ->distinct()
                ->count('hour');

            if ($used + count($hours) > $quota) {
                throw ReservationException::quotaExceeded($quota);
            }
        }
    }

    /**
     * Talebi onaylar. Slot satirlarina dokunulmaz; onlar talep aninda
     * zaten yazilmisti. expires_at temizlenir, cunku onaylanmis bir
     * randevunun otomatik dusmesi gerekmez.
     *
     * @throws ReservationException
     */
    public function approve(Reservation $reservation, User $admin): Reservation
    {
        $this->assertCanDecide($reservation, $admin);

        $reservation->update([
            'status' => ReservationStatus::Approved,
            'decided_by' => $admin->id,
            'decided_at' => now(),
            'expires_at' => null,
        ]);

        $this->logger->log(
            action: 'reservation.approved',
            subject: $reservation,
            description: sprintf(
                '#%d numarali randevu onaylandi (%s).',
                $reservation->id,
                $reservation->starts_at->format('d.m.Y H:i'),
            ),
            actor: $admin,
        );

        $reservation->refresh();

        $reservation->user?->notify(new ReservationApproved($reservation->load('slots.device')));

        return $reservation;
    }

    /**
     * Talebi reddeder. Gerekce zorunludur ve loga yazilir.
     * Slot satirlari SILINIR, boylece o saatler aninda baskasina acilir.
     *
     * @throws ReservationException
     */
    public function reject(Reservation $reservation, User $admin, string $reason): Reservation
    {
        $this->assertCanDecide($reservation, $admin);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ReservationException::rejectReasonRequired();
        }

        $rejected = DB::transaction(function () use ($reservation, $admin, $reason): Reservation {
            $reservation->update([
                'status' => ReservationStatus::Rejected,
                'reject_reason' => $reason,
                'decided_by' => $admin->id,
                'decided_at' => now(),
                'expires_at' => null,
            ]);

            $reservation->slots()->delete();

            $this->logger->log(
                action: 'reservation.rejected',
                subject: $reservation,
                description: sprintf('#%d numarali randevu reddedildi. Gerekce: %s', $reservation->id, $reason),
                meta: ['reason' => $reason],
                actor: $admin,
            );

            return $reservation->refresh();
        });

        $rejected->user?->notify(new ReservationRejected($rejected));

        return $rejected;
    }

    /**
     * Randevuyu iptal eder. Personel her zaman, ogrenci ise kendi
     * randevusunu ve ayarlardaki son iptal suresi dolmadan iptal edebilir.
     * Slot satirlari silinir.
     *
     * @throws ReservationException
     */
    public function cancel(Reservation $reservation, User $actor, ?string $reason = null): Reservation
    {
        if (Gate::forUser($actor)->denies('cancel', $reservation)) {
            throw ReservationException::notAllowed();
        }

        if ($reservation->status->isFinal()) {
            throw ReservationException::cannotCancel();
        }

        $deadlineHours = (int) Setting::get('cancellation_deadline_hours', 2);

        if (! $actor->isStaff() && ! $this->withinCancellationWindow($reservation, $deadlineHours)) {
            throw ReservationException::cancellationDeadlinePassed($deadlineHours);
        }

        $cancelled = DB::transaction(function () use ($reservation, $actor, $reason): Reservation {
            $reservation->update([
                'status' => ReservationStatus::Cancelled,
                'cancel_reason' => $reason,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'expires_at' => null,
            ]);

            $reservation->slots()->delete();

            $this->logger->log(
                action: 'reservation.cancelled',
                subject: $reservation,
                description: sprintf(
                    '#%d numarali randevu iptal edildi (%s).%s',
                    $reservation->id,
                    $actor->isStaff() ? 'yonetici' : 'ogrenci',
                    $reason !== null ? ' Sebep: '.$reason : '',
                ),
                meta: $reason !== null ? ['reason' => $reason] : [],
                actor: $actor,
            );

            return $reservation->refresh();
        });

        // Ogrenci kendi randevusunu iptal ettiyse mail gondermek anlamsiz.
        // Mail yalnizca merkez kaynakli iptallerde gider.
        if ($actor->isStaff() && $cancelled->user_id !== $actor->id) {
            $cancelled->user?->notify(new ReservationCancelledByCenter($cancelled));
        }

        return $cancelled;
    }

    /**
     * Suresi dolan bekleyen talepleri dusurur ve slotlarini serbest birakir.
     *
     * Zamanlanmis gorevden cagrilir. Her randevu KENDI transaction'inda
     * islenir: 50 talepten biri patlarsa digerleri yine duser. Hepsini tek
     * transaction'a koysaydik tek bir hata butun isi geri alirdi.
     *
     * @return int dusurulen talep sayisi
     */
    public function expirePending(): int
    {
        $count = 0;

        Reservation::query()
            ->where('status', ReservationStatus::Pending)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->with('user')
            ->chunkById(100, function ($reservations) use (&$count): void {
                foreach ($reservations as $reservation) {
                    DB::transaction(function () use ($reservation): void {
                        $reservation->update(['status' => ReservationStatus::Expired]);
                        $reservation->slots()->delete();

                        $this->logger->log(
                            action: 'reservation.expired',
                            subject: $reservation,
                            description: sprintf(
                                '#%d numarali talep karara baglanmadigi icin dustu.',
                                $reservation->id,
                            ),
                        );
                    });

                    $reservation->user?->notify(new ReservationExpired($reservation));
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Saati gecmis onayli randevulari "tamamlandi" yapar.
     *
     * Slot satirlari SILINMEZ: o saatler gecmiste kaldi, kimse yeniden
     * alamaz zaten, ve gecmis doluluk raporlarin kaynagi.
     *
     * @return int tamamlanan randevu sayisi
     */
    public function completeFinished(): int
    {
        $count = 0;

        Reservation::query()
            ->where('status', ReservationStatus::Approved)
            ->where('ends_at', '<=', now())
            ->chunkById(100, function ($reservations) use (&$count): void {
                foreach ($reservations as $reservation) {
                    $reservation->update(['status' => ReservationStatus::Completed]);

                    $this->logger->log(
                        action: 'reservation.completed',
                        subject: $reservation,
                        description: sprintf('#%d numarali randevu tamamlandi.', $reservation->id),
                    );

                    $count++;
                }
            });

        return $count;
    }

    /**
     * Onay ve ret icin ortak kontrol.
     * Yetki kontrolu arayuz katmaninda da var; burada tekrarlanmasinin sebebi
     * bu metotlarin ileride API, konsol komutu veya bot uzerinden de
     * cagrilabilecek olmasi.
     */
    private function assertCanDecide(Reservation $reservation, User $admin): void
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            throw ReservationException::notPending();
        }

        if (Gate::forUser($admin)->denies('decide', $reservation)) {
            throw ReservationException::notAllowed();
        }
    }

    private function withinCancellationWindow(Reservation $reservation, int $deadlineHours): bool
    {
        return now()->addHours($deadlineHours)->lessThanOrEqualTo($reservation->starts_at);
    }

    /**
     * Arayuzun "Iptal et" dugmesini gosterip gostermeyecegini sorabilmesi icin.
     * Kuralin tek kaynagi burasi; ekran kendi kopyasini tutmaz.
     */
    public function canCancel(Reservation $reservation, User $actor): bool
    {
        if (Gate::forUser($actor)->denies('cancel', $reservation)) {
            return false;
        }

        if ($reservation->status->isFinal()) {
            return false;
        }

        if ($actor->isStaff()) {
            return true;
        }

        return $this->withinCancellationWindow(
            $reservation,
            (int) Setting::get('cancellation_deadline_hours', 2),
        );
    }
}
