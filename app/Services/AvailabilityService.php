<?php

namespace App\Services;

use App\Enums\DeviceType;
use App\Models\CalendarBlock;
use App\Models\Device;
use App\Models\OpeningHour;
use App\Models\ReservationSlot;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Bir cihazin belirli bir gun/saatte randevuya acik olup olmadigini
 * tek yerden cevaplar. Uc kaynagi birlestirir:
 *   1. Haftalik calisma saatleri (opening_hours)
 *   2. Kapanislar (calendar_blocks) - tum merkez veya tek cihaz
 *   3. Doluluk defteri (reservation_slots)
 */
class AvailabilityService
{
    /** @var array<string, array<int, int>> gun basina acik saatler onbellegi */
    private array $openHoursCache = [];

    /** @var array<string, Collection<int, CalendarBlock>> gun basina kapanis onbellegi */
    private array $blockCache = [];

    /**
     * Bir zaman araligini tek tek saat kutularina boler.
     * Bitis dislayicidir ve gece yarisini gecen araliklar
     * dogal olarak iki ayri tarihe dagilir.
     *
     * @return array<int, array{date: string, hour: int}>
     */
    public function expandRange(CarbonInterface $startsAt, CarbonInterface $endsAt): array
    {
        $slots = [];
        $cursor = CarbonImmutable::parse($startsAt)->startOfHour();
        $end = CarbonImmutable::parse($endsAt)->startOfHour();

        while ($cursor < $end) {
            $slots[] = [
                'date' => $cursor->toDateString(),
                'hour' => (int) $cursor->format('G'),
            ];

            $cursor = $cursor->addHour();
        }

        return $slots;
    }

    /**
     * O gun merkezin acik oldugu saatler.
     * Tum merkezi kapatan bloklar bu listeden dusulur.
     *
     * @return array<int, int>
     */
    public function openHours(string $date): array
    {
        if (isset($this->openHoursCache[$date])) {
            return $this->openHoursCache[$date];
        }

        $weekday = CarbonImmutable::parse($date)->dayOfWeek;
        $rule = OpeningHour::forWeekday($weekday);

        if (! $rule || $rule->is_closed || $rule->opens_hour === null || $rule->closes_hour === null) {
            return $this->openHoursCache[$date] = [];
        }

        if ($rule->closes_hour <= $rule->opens_hour) {
            return $this->openHoursCache[$date] = [];
        }

        $hours = range($rule->opens_hour, $rule->closes_hour - 1);

        foreach ($this->blocksFor($date) as $block) {
            if (! $block->isCenterWide()) {
                continue;
            }

            $hours = array_filter($hours, fn (int $hour): bool => ! $block->coversHour($hour));
        }

        return $this->openHoursCache[$date] = array_values($hours);
    }

    public function isOpen(string $date, int $hour): bool
    {
        return in_array($hour, $this->openHours($date), true);
    }

    /**
     * Cihaz o saatte randevuya acik mi?
     * Doluluk kontrolu bunun disinda, ayrica yapilir.
     */
    public function isDeviceAvailable(Device $device, string $date, int $hour): bool
    {
        if (! $device->status->isBookable()) {
            return false;
        }

        if (! $this->isOpen($date, $hour)) {
            return false;
        }

        foreach ($this->blocksFor($date) as $block) {
            if ($block->device_id === $device->id && $block->coversHour($hour)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ogrenci ekraninin saat kutularini besler: o gun, o cihaz turu icin
     * saat basina "kac cihaz dolu / kac cihaz var".
     *
     * Toplam sayi, o saatte randevuya ACIK cihaz sayisidir; bakimdaki veya
     * bloklu cihaz toplama dahil edilmez. Yani 10 PC'den biri bakimdaysa
     * kutuda 9 yazar - sayiyi sisirip ogrenciye yalan soylemeyiz.
     *
     * @return array<int, array{total: int, busy: int, free: int}>
     */
    public function hourlyAvailability(string $date, DeviceType $type): array
    {
        $hours = $this->openHours($date);

        if ($hours === []) {
            return [];
        }

        $devices = Device::bookable()->ofType($type)->get();
        $slots = array_map(fn (int $hour): array => ['date' => $date, 'hour' => $hour], $hours);
        $occupied = $this->occupiedKeys($slots);

        $result = [];

        foreach ($hours as $hour) {
            $total = 0;
            $busy = 0;

            foreach ($devices as $device) {
                if (! $this->isDeviceAvailable($device, $date, $hour)) {
                    continue;
                }

                $total++;

                if (isset($occupied[$this->key($device->id, $date, $hour)])) {
                    $busy++;
                }
            }

            $result[$hour] = ['total' => $total, 'busy' => $busy, 'free' => $total - $busy];
        }

        return $result;
    }

    /**
     * Kisi sayisindan kac cihaz gerektigini hesaplar.
     * PC kapasitesi 1 oldugu icin 4 kisi = 4 PC; PS kapasitesi 4 oldugu
     * icin 4 kisi = 1 PS. Kapasite admin panelinden degisirse bu hesap
     * kendiliginden uyar, koda gomulu bir sayi yok.
     */
    public function requiredDeviceCount(DeviceType $type, int $personCount): int
    {
        $personCount = max(1, $personCount);
        $capacity = (int) Device::bookable()->ofType($type)->max('capacity');

        if ($capacity < 1) {
            return $personCount;
        }

        return (int) ceil($personCount / $capacity);
    }

    /**
     * Verilen saat kutularinin TAMAMI icin bos olan cihazlar.
     * Randevu atamasi bu listeden yapilir.
     *
     * @param  array<int, array{date: string, hour: int}>  $slots
     * @return Collection<int, Device>
     */
    public function freeDevicesFor(array $slots, DeviceType $type): Collection
    {
        if ($slots === []) {
            return collect();
        }

        $devices = Device::bookable()->ofType($type)->orderBy('sort_order')->get();
        $occupied = $this->occupiedKeys($slots);

        return $devices->filter(function (Device $device) use ($slots, $occupied): bool {
            foreach ($slots as $slot) {
                if (! $this->isDeviceAvailable($device, $slot['date'], $slot['hour'])) {
                    return false;
                }

                if (isset($occupied[$this->key($device->id, $slot['date'], $slot['hour'])])) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Ogrencinin gorecegi doluluk izgarasi: cihaz x saat.
     * Her hucre 'free', 'busy' veya 'closed' doner.
     *
     * @return array{hours: array<int, int>, rows: array<int, array{device: Device, cells: array<int, string>}>}
     */
    public function grid(string $date, ?DeviceType $type = null): array
    {
        $hours = $this->openHours($date);

        $query = Device::bookable()->orderBy('sort_order');

        if ($type instanceof DeviceType) {
            $query->ofType($type);
        }

        $devices = $query->get();

        $slots = array_map(fn (int $hour): array => ['date' => $date, 'hour' => $hour], $hours);
        $occupied = $this->occupiedKeys($slots);

        $rows = $devices->map(function (Device $device) use ($hours, $date, $occupied): array {
            $cells = [];

            foreach ($hours as $hour) {
                if (! $this->isDeviceAvailable($device, $date, $hour)) {
                    $cells[$hour] = 'closed';

                    continue;
                }

                $cells[$hour] = isset($occupied[$this->key($device->id, $date, $hour)])
                    ? 'busy'
                    : 'free';
            }

            return ['device' => $device, 'cells' => $cells];
        })->all();

        return ['hours' => $hours, 'rows' => $rows];
    }

    /**
     * Dolu olan cihaz-gun-saat kombinasyonlari.
     *
     * @param  array<int, array{date: string, hour: int}>  $slots
     * @return array<string, true>
     */
    private function occupiedKeys(array $slots): array
    {
        $dates = array_values(array_unique(array_column($slots, 'date')));

        if ($dates === []) {
            return [];
        }

        // Burada whereIn('date', ...) KULLANILMAZ: tarih kolonu surucuye gore
        // "2026-10-23" ya da "2026-10-23 00:00:00" olarak saklanabiliyor ve
        // duz esitlik MySQL'de calisirken SQLite'ta sessizce bos sonuc donuyor.
        // whereDate her iki durumda da dogru calisir.
        return ReservationSlot::query()
            ->where(function ($query) use ($dates): void {
                foreach ($dates as $date) {
                    $query->orWhereDate('date', $date);
                }
            })
            ->get(['device_id', 'date', 'hour'])
            ->mapWithKeys(fn (ReservationSlot $slot): array => [
                $this->key($slot->device_id, $slot->date->toDateString(), $slot->hour) => true,
            ])
            ->all();
    }

    /** @return Collection<int, CalendarBlock> */
    private function blocksFor(string $date): Collection
    {
        return $this->blockCache[$date] ??= CalendarBlock::coveringDate($date)->get();
    }

    private function key(int $deviceId, string $date, int $hour): string
    {
        return $deviceId.':'.$date.':'.$hour;
    }
}
