<?php

namespace App\Livewire\Reservations;

use App\Enums\DeviceType;
use App\Exceptions\ReservationException;
use App\Models\Announcement;
use App\Models\Setting;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Ogrencinin randevu talebi olusturdugu ekran.
 *
 * Akis: cihaz turu -> kisi sayisi -> saat secimi -> grup bilgileri.
 *
 * Buradaki kurallar yalnizca KULLANIM KOLAYLIGI icindir: dolu saati
 * tiklatmamak, gecersiz bitis saatini hic gostermemek gibi. Guvenlik
 * tarafi ReservationService'te; bu ekran atlatilsa bile oradaki
 * kontroller ve veritabani kisiti ayakta kalir.
 */
#[Title('Randevu al')]
class Create extends Component
{
    public string $deviceType = 'pc';

    public int $personCount = 1;

    public string $date = '';

    /** 'Y-m-d H:i:s' — secili aralik, bitis dislayici */
    public ?string $startsAt = null;

    public ?string $endsAt = null;

    /** @var array<int, array<string, string>> */
    public array $people = [];

    public string $studentNote = '';

    public string $errorMessage = '';

    public string $successMessage = '';

    public function mount(): void
    {
        $this->date = CarbonImmutable::now()->toDateString();
    }

    // ------------------------------------------------------------- secimler

    public function updatedDeviceType(): void
    {
        $this->clearSelection();
    }

    public function updatedPersonCount(): void
    {
        $this->personCount = max(1, min(20, $this->personCount));
        $this->syncPeople();
        $this->clearSelection();
    }

    public function previousDay(): void
    {
        $previous = CarbonImmutable::parse($this->date)->subDay();

        // Gecmis gune gitmeye gerek yok
        if ($previous->lessThan(CarbonImmutable::now()->startOfDay())) {
            return;
        }

        $this->date = $previous->toDateString();
        $this->clearSelection();
    }

    public function nextDay(): void
    {
        $this->date = CarbonImmutable::parse($this->date)->addDay()->toDateString();
        $this->clearSelection();
    }

    /**
     * Bir saat kutusuna tiklandiginda:
     *  - secim yoksa, tiklanan saatten once ise veya mevcut secimin icindeyse
     *    yeni bir 1 saatlik secim baslatir
     *  - secimin bitisinden sonraysa araligi oraya kadar uzatir
     */
    public function selectHour(string $date, int $hour): void
    {
        $this->errorMessage = '';

        $tiles = collect($this->buildTiles())->keyBy('key');
        $key = $date.' '.$hour;

        if (! isset($tiles[$key]) || ! $tiles[$key]['selectable']) {
            return;
        }

        $clicked = CarbonImmutable::parse($date)->setTime($hour, 0);
        $start = $this->startsAt ? CarbonImmutable::parse($this->startsAt) : null;
        $end = $this->endsAt ? CarbonImmutable::parse($this->endsAt) : null;

        $startsNewSelection = $start === null
            || $end === null
            || $clicked->lessThan($end);

        if ($startsNewSelection) {
            $this->startsAt = $clicked->toDateTimeString();
            $this->endsAt = $clicked->addHour()->toDateTimeString();

            return;
        }

        $candidateEnd = $clicked->addHour();
        $hours = (int) $start->diffInHours($candidateEnd);
        $max = (int) Setting::get('max_reservation_hours', 6);

        if ($hours > $max) {
            $this->errorMessage = "Randevu en fazla {$max} saat olabilir.";

            return;
        }

        // Aradaki her saat secilebilir olmali; arada dolu bir saat varsa
        // araligi uzatmayiz, cunku sunucu zaten reddederdi.
        $cursor = $start;

        while ($cursor->lessThan($candidateEnd)) {
            $cursorKey = $cursor->toDateString().' '.(int) $cursor->format('G');

            if (! isset($tiles[$cursorKey]) || ! $tiles[$cursorKey]['selectable']) {
                $this->errorMessage = 'Seçtiğin aralıkta dolu bir saat var.';

                return;
            }

            $cursor = $cursor->addHour();
        }

        $this->endsAt = $candidateEnd->toDateTimeString();
    }

    public function clearSelection(): void
    {
        $this->startsAt = null;
        $this->endsAt = null;
        $this->errorMessage = '';
    }

    // ------------------------------------------------------------- gonderim

    public function submit(ReservationService $reservations, AvailabilityService $availability): void
    {
        $this->errorMessage = '';
        $this->successMessage = '';

        if ($this->startsAt === null || $this->endsAt === null) {
            $this->errorMessage = 'Önce bir saat aralığı seç.';

            return;
        }

        $this->syncPeople();

        $this->validate([
            'people.*.first_name' => ['required', 'string', 'max:60'],
            'people.*.last_name' => ['required', 'string', 'max:60'],
            'people.*.department' => ['nullable', 'string', 'max:120'],
            'people.*.student_no' => ['nullable', 'string', 'max:20'],
            'people.*.phone' => ['nullable', 'string', 'max:20'],
            'studentNote' => ['nullable', 'string', 'max:500'],
        ], attributes: [
            'people.*.first_name' => 'ad',
            'people.*.last_name' => 'soyad',
        ]);

        $type = DeviceType::from($this->deviceType);

        try {
            $reservation = $reservations->create(Auth::user(), [
                'starts_at' => $this->startsAt,
                'ends_at' => $this->endsAt,
                'device_type' => $type,
                'device_count' => $availability->requiredDeviceCount($type, $this->personCount),
                'person_count' => $this->personCount,
                'student_note' => $this->studentNote !== '' ? $this->studentNote : null,
                'people' => $this->people,
            ]);
        } catch (ReservationException $exception) {
            // Form verisi KORUNUR: ogrenci 5 kisinin bilgisini yeniden yazmasin
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->successMessage = sprintf(
            'Talebin alındı (#%d). %s için onay bekliyor.',
            $reservation->id,
            $reservation->starts_at->format('d.m.Y H:i'),
        );

        $this->clearSelection();
        $this->studentNote = '';

        // Onay mesaji sayfanin tepesinde; form uzun oldugu icin kullanici
        // gonderdikten sonra onu goremiyordu. Tepeye tasiyoruz.
        $this->js('window.scrollTo({ top: 0, behavior: "smooth" })');
    }

    // -------------------------------------------------------------- yardimci

    /** Kisi sayisi degisince grup formu satirlarini ayarlar. */
    private function syncPeople(): void
    {
        $needed = max(0, $this->personCount - 1);

        $this->people = array_slice($this->people, 0, $needed);

        while (count($this->people) < $needed) {
            $this->people[] = [
                'first_name' => '',
                'last_name' => '',
                'department' => '',
                'student_no' => '',
                'phone' => '',
            ];
        }
    }

    /**
     * Saat kutulari. Secili gunun acik saatleri + ertesi gunun ilk
     * (max sure - 1) saati; boylece 23-02 gibi gece yarisini gecen
     * araliklar da tek ekrandan secilebiliyor.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildTiles(): array
    {
        $availability = app(AvailabilityService::class);
        $type = DeviceType::from($this->deviceType);

        $required = $availability->requiredDeviceCount($type, $this->personCount);
        $maxHours = (int) Setting::get('max_reservation_hours', 6);
        $now = CarbonImmutable::now();

        $start = $this->startsAt ? CarbonImmutable::parse($this->startsAt) : null;
        $end = $this->endsAt ? CarbonImmutable::parse($this->endsAt) : null;

        $nextDate = CarbonImmutable::parse($this->date)->addDay()->toDateString();
        $tiles = [];

        foreach ([$this->date, $nextDate] as $index => $date) {
            $hourly = $availability->hourlyAvailability($date, $type);

            if ($index === 1) {
                $hourly = array_slice($hourly, 0, max(0, $maxHours - 1), true);
            }

            foreach ($hourly as $hour => $counts) {
                $at = CarbonImmutable::parse($date)->setTime($hour, 0);
                $isPast = $at->lessThanOrEqualTo($now);

                $tiles[] = [
                    'key' => $date.' '.$hour,
                    'date' => $date,
                    'hour' => $hour,
                    'label' => sprintf('%02d–%02d', $hour, ($hour + 1) % 24),
                    'total' => $counts['total'],
                    'busy' => $counts['busy'],
                    'free' => $counts['free'],
                    'isNextDay' => $index === 1,
                    'selectable' => ! $isPast && $counts['free'] >= $required,
                    'selected' => $start && $end && $at->greaterThanOrEqualTo($start) && $at->lessThan($end),
                ];
            }
        }

        return $tiles;
    }

    public function render(): View
    {
        $availability = app(AvailabilityService::class);
        $type = DeviceType::from($this->deviceType);

        return view('livewire.reservations.create', [
            // Duyurularin cogu randevu kararini etkiler (kapanis, turnuva,
            // bakim). Ana sayfaya gommek yerine karar aninda gosteriliyor.
            'announcements' => Announcement::active()->latest()->get(),
            'tiles' => $this->buildTiles(),
            'requiredDevices' => $availability->requiredDeviceCount($type, $this->personCount),
            'canGoBack' => CarbonImmutable::parse($this->date)->greaterThan(CarbonImmutable::now()->startOfDay()),
            'summary' => $this->startsAt && $this->endsAt
                ? [
                    'starts' => CarbonImmutable::parse($this->startsAt),
                    'ends' => CarbonImmutable::parse($this->endsAt),
                    'hours' => (int) CarbonImmutable::parse($this->startsAt)->diffInHours($this->endsAt),
                ]
                : null,
        ]);
    }
}
