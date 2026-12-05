<?php

namespace App\Services;

use App\Enums\DeviceType;
use App\Enums\WorkWeekStatus;
use App\Models\CalendarBlock;
use App\Models\Device;
use App\Models\OpeningHour;
use App\Models\ReservationSlot;
use App\Models\Setting;
use App\Models\ShiftAssignment;
use App\Models\WorkWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Bir cihazin belirli bir gun/saatte randevuya acik olup olmadigini
 * tek yerden cevaplar. Bes kaynagi birlestirir:
 *   0. Merkezin ana salteri (settings.reservations_open)
 *   1. Haftalik calisma saatleri (opening_hours)
 *   2. Yayinlanmis nobet cizelgesi (shift_assignments)
 *   3. Kapanislar (calendar_blocks) - tum merkez veya tek cihaz
 *   4. Doluluk defteri (reservation_slots)
 *
 * Katmanlarin hepsi DARALTIYOR, hicbiri genisletmiyor. Sira onemli
 * degil, kesisim aliniyor; ama "bu saat neden kapali" sorusunun
 * cevabi icin sira anlamli, o yuzden boyle numaralandi.
 */
class AvailabilityService
{
    /** @var array<string, array<int, int>> gun basina acik saatler onbellegi */
    private array $openHoursCache = [];

    /** @var array<string, array<int, int>> cizelge uygulanmadan onceki saatler */
    private array $baseHoursCache = [];

    /**
     * Gun basina nobetci bulunan saatler.
     *
     * null = o gunu kapsayan YAYINLANMIS hafta yok, cizelge daraltma
     * yapmiyor. Bos dizi = hafta yayinda ama o gun hic nobetci yok.
     * Ikisini ayirmak sart: biri "cizelge devrede degil", digeri
     * "cizelge devrede ve o gun kapali" demek.
     *
     * @var array<string, array<int, int>|null>
     */
    private array $staffedCache = [];

    /** Ana salter; istek basina bir kez okunur. */
    private ?bool $centerOpen = null;

    /** @var array<string, Collection<int, CalendarBlock>> gun basina kapanis onbellegi */
    private array $blockCache = [];

    /** @var Collection<int, OpeningHour>|null haftalik kural tablosu (7 satir) */
    private ?Collection $weekdayRules = null;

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
     * Merkez randevuya tumden acik mi? (ana salter)
     *
     * Calisma saatlerinden ve kapanislardan BAGIMSIZ, tek bir evet/hayir.
     * Kapanis "28 Ekim tatil" demek; bu "su an randevu almiyoruz" demek -
     * tarihi yok, sebebi yok, bir tiklamayla geri aciliyor.
     */
    public function centerIsOpen(): bool
    {
        return $this->centerOpen ??= (bool) Setting::get('reservations_open', true);
    }

    /**
     * O gun ogrencinin randevu alabilecegi saatler.
     *
     * Taban saatlerin (bkz. baseOpenHours) uzerine nobet cizelgesi
     * biniyor: hafta yayindaysa yalnizca nobetci bulunan saatler acik
     * kaliyor. Hafta yayinlanmamissa cizelge hic devreye girmiyor -
     * kimse formu doldurmadi diye merkez kilitlenmesin.
     *
     * @return array<int, int>
     */
    public function openHours(string $date): array
    {
        if (isset($this->openHoursCache[$date])) {
            return $this->openHoursCache[$date];
        }

        $hours = $this->baseOpenHours($date);

        if ($hours === []) {
            return $this->openHoursCache[$date] = [];
        }

        $staffed = $this->staffedHours($date);

        if ($staffed === null) {
            return $this->openHoursCache[$date] = $hours;
        }

        return $this->openHoursCache[$date] = array_values(array_intersect($hours, $staffed));
    }

    /**
     * Cizelgeden ONCEKI saatler: salter + haftalik kural + kapanislar.
     *
     * Cizelgeyi ureten servis bunu kullaniyor, openHours'u degil.
     * Kullansaydi dongu olurdu: cizelge acik saatleri belirliyor, acik
     * saatler cizelgeyi belirliyor. Nobet atanabilecek saatlerin
     * kaynagi bu taban.
     *
     * @return array<int, int>
     */
    public function baseOpenHours(string $date): array
    {
        if (isset($this->baseHoursCache[$date])) {
            return $this->baseHoursCache[$date];
        }

        /*
         * Salter kapaliysa o gun hicbir saat acik degil.
         *
         * Kontrol BURADA duruyor, cunku burasi "acik mi" sorusunun tek
         * cevap verildigi yer: ogrencinin saat tahtasi bosaliyor, gun
         * seridi 'closed' gosteriyor, ReservationService::assertCenterOpen
         * tarayicidan gelen bir talebi reddediyor ve raporlar kapali gunu
         * dolu saymiyor. Salteri her ekranda ayri ayri sormak gerekmedi.
         */
        if (! $this->centerIsOpen()) {
            return $this->baseHoursCache[$date] = [];
        }

        $weekday = CarbonImmutable::parse($date)->dayOfWeek;
        $rule = $this->ruleForWeekday($weekday);

        if (! $rule || $rule->is_closed || $rule->opens_hour === null || $rule->closes_hour === null) {
            return $this->baseHoursCache[$date] = [];
        }

        if ($rule->closes_hour <= $rule->opens_hour) {
            return $this->baseHoursCache[$date] = [];
        }

        $hours = range($rule->opens_hour, $rule->closes_hour - 1);

        foreach ($this->blocksFor($date) as $block) {
            if (! $block->isCenterWide()) {
                continue;
            }

            $hours = array_filter($hours, fn (int $hour): bool => ! $block->coversHour($hour));
        }

        return $this->baseHoursCache[$date] = array_values($hours);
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
     * Gun seridindeki noktalar icin KABA doluluk: gun basina
     * "kac cihaz-saat dolu / kac cihaz-saat var".
     *
     * Neden ayri bir metod? Her gun icin hourlyAvailability() cagirmak
     * 7 gun x 3 sorgu ederdi ve bu ekran Livewire ile her tiklamada
     * yeniden ciziliyor. Burada cihazlar bir kez, dolu saatler tek
     * sorguda, kapanislar tek sorguda cekiliyor; gerisi bellekte.
     * Gun sayisindan bagimsiz olarak toplam 3 sorgu.
     *
     * @param  array<int, string>  $dates
     * @return array<string, array{total: int, busy: int, level: string}>
     */
    public function dayLoad(array $dates, DeviceType $type): array
    {
        if ($dates === []) {
            return [];
        }

        $this->primeBlocks($dates);
        $this->primeStaffed($dates);

        $devices = Device::bookable()->ofType($type)->get();
        $occupied = $this->occupiedKeys(
            array_map(fn (string $date): array => ['date' => $date, 'hour' => 0], $dates)
        );

        $result = [];

        foreach ($dates as $date) {
            $total = 0;
            $busy = 0;

            foreach ($this->openHours($date) as $hour) {
                foreach ($devices as $device) {
                    if (! $this->isDeviceAvailable($device, $date, $hour)) {
                        continue;
                    }

                    $total++;

                    if (isset($occupied[$this->key($device->id, $date, $hour)])) {
                        $busy++;
                    }
                }
            }

            // Kapali gun "dolu" degildir, ayri bir durumdur: ogrenci
            // "yer yok" ile "merkez kapali"yi ayirt edebilmeli.
            $level = match (true) {
                $total === 0 => 'closed',
                $busy >= $total => 'full',
                $busy / $total >= 0.6 => 'tight',
                default => 'free',
            };

            $result[$date] = ['total' => $total, 'busy' => $busy, 'level' => $level];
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

    /**
     * O gun nobetci bulunan saatler, ya da cizelge devrede degilse null.
     *
     * @return array<int, int>|null
     */
    private function staffedHours(string $date): ?array
    {
        if (! array_key_exists($date, $this->staffedCache)) {
            $this->primeStaffed([$date]);
        }

        return $this->staffedCache[$date];
    }

    /**
     * Bir grup gunun nobet bilgisini SABIT sayida sorguyla cekip
     * onbellege dagitir: biri yayinlanmis haftalar, biri atamalar.
     *
     * Iki sorgu gerekiyor, cunku "hafta yayinda ama o gun kimse yok"
     * ile "o gunu kapsayan yayinlanmis hafta yok" ayri seyler ve
     * yalnizca atama satirlarina bakarak ikisi ayirt edilemez. Birinde
     * merkez kapanmali, digerinde hicbir sey degismemeli.
     *
     * @param  array<int, string>  $dates
     */
    private function primeStaffed(array $dates): void
    {
        $missing = array_values(array_filter(
            array_unique($dates),
            fn (string $date): bool => ! array_key_exists($date, $this->staffedCache),
        ));

        if ($missing === []) {
            return;
        }

        $mondays = array_values(array_unique(array_map(
            fn (string $date): string => WorkWeek::mondayOf($date)->toDateString(),
            $missing,
        )));

        $published = WorkWeek::query()
            ->where('status', WorkWeekStatus::Published)
            ->where(function ($query) use ($mondays): void {
                foreach ($mondays as $monday) {
                    $query->orWhereDate('starts_on', $monday);
                }
            })
            ->pluck('starts_on')
            ->map(fn ($date): string => CarbonImmutable::parse($date)->toDateString())
            ->all();

        $covered = array_values(array_filter(
            $missing,
            fn (string $date): bool => in_array(WorkWeek::mondayOf($date)->toDateString(), $published, true),
        ));

        $byDate = [];

        if ($covered !== []) {
            // whereIn degil orWhereDate: tarih kolonu surucuye gore
            // saat bilgisiyle saklanabiliyor (bkz. occupiedKeys).
            $byDate = ShiftAssignment::query()
                ->where(function ($query) use ($covered): void {
                    foreach ($covered as $date) {
                        $query->orWhereDate('date', $date);
                    }
                })
                ->get(['date', 'hour'])
                ->groupBy(fn (ShiftAssignment $row): string => $row->date->toDateString())
                ->map(fn (Collection $rows): array => $rows->pluck('hour')->unique()->sort()->values()->all())
                ->all();
        }

        foreach ($missing as $date) {
            $this->staffedCache[$date] = in_array($date, $covered, true)
                ? ($byDate[$date] ?? [])
                : null;
        }
    }

    /**
     * Haftalik calisma kurali.
     *
     * OpeningHour::forWeekday() her cagrida sorgu atiyor; gun seridi
     * 7 gun sordugunda bu tek basina 7 sorgu demekti. Tablo 7 satir
     * oldugu icin hepsini bir kez cekip bellekte tutuyoruz.
     */
    private function ruleForWeekday(int $weekday): ?OpeningHour
    {
        $this->weekdayRules ??= OpeningHour::all()->keyBy('weekday');

        return $this->weekdayRules->get($weekday);
    }

    /**
     * Bir grup gunun kapanislarini TEK sorguda cekip onbellege dagitir.
     * blocksFor() sonrasinda bu gunler icin sorgu atmaz.
     *
     * @param  array<int, string>  $dates
     */
    private function primeBlocks(array $dates): void
    {
        $missing = array_values(array_filter(
            array_unique($dates),
            fn (string $date): bool => ! isset($this->blockCache[$date])
        ));

        if ($missing === []) {
            return;
        }

        sort($missing);

        $blocks = CalendarBlock::coveringRange($missing[0], end($missing))->get();

        foreach ($missing as $date) {
            $this->blockCache[$date] = $blocks->filter(
                fn (CalendarBlock $block): bool => $block->starts_on->toDateString() <= $date
                    && $block->ends_on->toDateString() >= $date
            )->values();
        }
    }

    private function key(int $deviceId, string $date, int $hour): string
    {
        return $deviceId.':'.$date.':'.$hour;
    }
}
