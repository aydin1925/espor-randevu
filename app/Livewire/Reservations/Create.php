<?php

namespace App\Livewire\Reservations;

use App\Enums\DeviceType;
use App\Exceptions\ReservationException;
use App\Models\Announcement;
use App\Models\Device;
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
    /** Gun seridinde kac gun gorunur (bugun dahil). */
    private const STRIP_DAYS = 7;

    public string $deviceType = 'pc';

    public int $personCount = 1;

    public string $date = '';

    /** Cihaz ve alan temizligi kurali onaylandi mi? */
    public bool $rulesAccepted = false;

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

        /*
         * Varsayilan tur 'pc', ama envanterde randevuya acik bilgisayar
         * olmayabilir. Secili tur kapaliysa ilk acik ture geciliyor;
         * yoksa ogrenci bos bir takvime bakip "neden hicbir saat yok"
         * diye soruyor.
         */
        $available = $this->availableTypes();

        if ($available !== [] && ! array_key_exists($this->deviceType, $available)) {
            $this->deviceType = (string) array_key_first($available);
        }
    }

    /**
     * Randevuya acik cihazlarin tur bazinda sayisi: ['pc' => 10].
     *
     * Ekranin tur dugmeleri bu diziden uretiliyor, elle yazilmis bir
     * listeden degil. Tek dogru kaynak cihazin kendi durumu: yonetici
     * tek konsolu 'Pasif' yapinca PlayStation secenegi kendiliginden
     * kayboluyor, cihaz geri aktif olunca kendiliginden donuyor.
     * Ikinci bir "konsol randevuya acik mi" ayari olsaydi iki yerden
     * kapatilabilen, dolayisiyla iki yere bakmayi gerektiren bir sey
     * olurdu.
     *
     * @return array<string, int>
     */
    private function availableTypes(): array
    {
        $counts = [];

        /*
         * Tur basina ayri sayim: tek bir GROUP BY sorgusu da olurdu ama
         * 'type' kolonu DeviceType'a cast edildigi icin pluck anahtari
         * enum nesnesi olup diziye anahtar olamiyor. Iki tur varken iki
         * COUNT sorgusunun bedeli yok, karsiliginda cast surprizi de yok.
         */
        foreach (DeviceType::cases() as $type) {
            $adet = Device::query()->bookable()->ofType($type)->count();

            if ($adet > 0) {
                $counts[$type->value] = $adet;
            }
        }

        return $counts;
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

    /**
     * Gun seridinden bir gune gecer.
     *
     * Gelen tarih DOGRULANIR. Livewire metodlari tarayicidan cagrilabilir,
     * yani istemci buraya istedigi tarihi yollayabilir; seridin disindaki
     * bir gun kabul edilmez. Kendi basina guvenlik acigi degil (randevu
     * kurallari zaten sunucuda), ama ekranin sozunu tutmasi icin gerekli.
     */
    public function selectDay(string $date): void
    {
        $day = CarbonImmutable::parse($date)->startOfDay();
        $today = CarbonImmutable::now()->startOfDay();

        if ($day->lessThan($today) || $day->greaterThan($today->addDays(self::STRIP_DAYS - 1))) {
            return;
        }

        $this->date = $day->toDateString();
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

        // Ekranda dugme zaten kapali, ama buraya da bakiyoruz: Livewire
        // metodu tarayicidan dogrudan cagrilabilir. Kapali dugme bir
        // kolaylik, kural degil.
        if (! $this->rulesAccepted) {
            $this->errorMessage = 'Göndermeden önce kullanım kurallarını onayla.';

            return;
        }

        $this->syncPeople();

        $this->validate([
            'people.*.first_name' => ['required', 'string', 'max:60'],
            'people.*.last_name' => ['required', 'string', 'max:60'],
            'people.*.department' => ['nullable', 'string', 'max:120'],
            'people.*.student_no' => ['nullable', 'string', 'max:20'],
            'people.*.phone' => ['required', 'string', 'max:20'],
            'studentNote' => ['nullable', 'string', 'max:500'],
        ], attributes: [
            'people.*.first_name' => 'ad',
            'people.*.last_name' => 'soyad',
            'people.*.phone' => 'telefon',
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
                'rules_version' => (string) config('espor.rules_version'),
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

        // Yeni talep yeni onay ister; kutu isaretli kalmasin.
        $this->rulesAccepted = false;

        // Onay mesaji sayfanin tepesinde; form uzun oldugu icin kullanici
        // gonderdikten sonra onu goremiyordu. Tepeye tasiyoruz.
        $this->js('window.scrollTo({ top: 0, behavior: "smooth" })');
    }

    // -------------------------------------------------------------- yardimci

    /**
     * Gonderimi engelleyen ilk eksigi dondurur, yoksa null.
     *
     * Burasi yalnizca EKRAN icindir; gercek kontroller submit() ve
     * ReservationService'te. Ayni kurali iki yerde yazmamak icin
     * sirayi tek bir yerde tutuyoruz.
     */
    private function blocker(): ?string
    {
        /*
         * Sira onemli: once merkez acik mi, sonra cihaz var mi.
         *
         * Ikisi birden olabilir (salter kapali VE butun cihazlar pasif);
         * o durumda ogrenciye soylenecek dogru sebep salterdir, cunku
         * cihazlar aktif olsa da randevu alamayacak.
         */
        if (! app(AvailabilityService::class)->centerIsOpen()) {
            return 'Merkez şu anda randevuya kapalı';
        }

        /*
         * Hicbir cihaz randevuya acik degilse geri kalan her sey
         * anlamsiz: saat secimi de, kural onayi da.
         */
        if ($this->availableTypes() === []) {
            return 'Şu anda randevuya açık cihaz yok';
        }

        if ($this->startsAt === null || $this->endsAt === null) {
            return 'Başlangıç saatine, sonra bitiş saatine dokun';
        }

        foreach ($this->people as $person) {
            foreach (['first_name', 'last_name', 'phone'] as $field) {
                if (trim((string) ($person[$field] ?? '')) === '') {
                    return 'Yanındakilerin bilgilerini tamamla';
                }
            }
        }

        if (! $this->rulesAccepted) {
            return 'Göndermek için yukarıdaki kuralı onayla';
        }

        return null;
    }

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
     * Gun seridi: bugunden baslayan STRIP_DAYS gun.
     *
     * Her gunun altindaki cubuk o gunun kaba dolulugunu gosteriyor.
     * Doluluk tek serviste, gun sayisindan bagimsiz 3 sorguyla
     * hesaplaniyor - bkz. AvailabilityService::dayLoad().
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDays(): array
    {
        $availability = app(AvailabilityService::class);
        $type = DeviceType::from($this->deviceType);
        $today = CarbonImmutable::now()->startOfDay();

        $dates = [];

        for ($i = 0; $i < self::STRIP_DAYS; $i++) {
            $dates[] = $today->addDays($i)->toDateString();
        }

        $load = $availability->dayLoad($dates, $type);

        return array_map(function (string $date) use ($load, $today): array {
            $day = CarbonImmutable::parse($date);
            $isToday = $date === $today->toDateString();

            return [
                'date' => $date,
                // Ust satir: bugun "Bugün", ayin 1'inde ay kisaltmasi
                // (ay degisimi serit icinde boylece kendini belli eder),
                // digerlerinde gun adinin kisasi.
                'top' => $isToday
                    ? 'Bugün'
                    : ($day->day === 1 ? $day->translatedFormat('M') : $day->translatedFormat('D')),
                'marked' => $isToday || $day->day === 1,
                'num' => $day->format('d'),
                'level' => $load[$date]['level'] ?? 'closed',
                'selected' => $date === $this->date,
                'aria' => $day->translatedFormat('d F Y, l').' · '.match ($load[$date]['level'] ?? 'closed') {
                    'closed' => 'kapalı',
                    'full' => 'dolu',
                    'tight' => 'az yer var',
                    default => 'yer var',
                },
            ];
        }, $dates);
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
                    // Baslangic ve bitis AYRI: kutuda baslangic buyuk,
                    // bitis kucuk yaziliyor. Secilen sey baslangic saati,
                    // vurgu da onda olmali.
                    'from' => sprintf('%02d', $hour),
                    'to' => sprintf('%02d', ($hour + 1) % 24),
                    // Icinde bulundugumuz saat. Secilemez (gecmis sayilir)
                    // ama "gunun neresindeyim" sorusunun cevabi bu.
                    'isNow' => $at->equalTo($now->startOfHour()),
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
            'centerOpen' => $availability->centerIsOpen(),
            'availableTypes' => $this->availableTypes(),
            'tiles' => $this->buildTiles(),
            'days' => $this->buildDays(),
            'requiredDevices' => $availability->requiredDeviceCount($type, $this->personCount),
            // Gonderimi engelleyen ILK eksik. Ozet cubugu bunu yaziyor,
            // boylece ogrenci kapali dugmeye bakip "neden" diye sormuyor.
            'blocker' => $this->blocker(),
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
