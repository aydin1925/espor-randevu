<?php

namespace App\Livewire\Admin\Availability;

use App\Enums\WorkWeekStatus;
use App\Models\StaffAvailability;
use App\Models\StaffWeekResponse;
use App\Models\WorkWeek;
use App\Services\AvailabilityService;
use App\Services\AvailabilityWindow;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Personelin "bu hafta su saatlerde bosum" dedigi ekran.
 *
 * Merkezde calisan herkes ogrenci ve ders programi her donem degisiyor;
 * bu yuzden musaitlik kalici bir ayar degil, HAFTAYA ozel bir beyan.
 * Gecen haftanin beyani bu haftaya tasinmiyor - tasinsaydi kimse
 * guncellemez, cizelge de yanlis veriyle uretilirdi.
 *
 * Secimler tiklandikca degil KAYDET'e basildiginda yaziliyor: ekran
 * yuzlerce kutudan olusuyor, her tiklamada sunucuya gitmek hem yavas
 * hem de yarim kalmis bir secimi kaydedilmis gibi gosterirdi.
 */
#[Title('Boş saatlerim')]
class Index extends Component
{
    use AuthorizesRequests;

    /** Hangi haftaya bakiliyor: o haftanin pazartesisi. */
    public string $weekStart = '';

    /** @var array<string, bool> "Y-m-d H" => true */
    public array $selected = [];

    public string $message = '';

    /** Ileriye kac hafta gidilebilir. */
    private const MAX_WEEKS_AHEAD = 3;

    public function mount(): void
    {
        $this->authorize('availability.declare');

        // Varsayilan GELECEK hafta: bu haftanin cizelgesi cogunlukla
        // yayinlanmis oluyor, doldurulacak olan bir sonraki.
        $this->weekStart = WorkWeek::mondayOf(CarbonImmutable::now()->addWeek())->toDateString();

        $this->loadSelection();
    }

    /**
     * Panel bu kisi icin kilitli mi?
     *
     * Kilitliyken ekran tek bir is yapiyor: cevabi almak. Hafta
     * gezinmesi de kapaniyor - baska bir haftayi kaydedip "doldurdum"
     * sanmak mumkun olmamali.
     */
    private function locked(): bool
    {
        return app(AvailabilityWindow::class)->blocks(Auth::user());
    }

    // ----------------------------------------------------------- gezinme

    public function goToWeek(int $offset): void
    {
        if ($this->locked()) {
            return;
        }

        $hedef = WorkWeek::mondayOf($this->weekStart)->addWeeks($offset);
        $enErken = WorkWeek::mondayOf(CarbonImmutable::now());
        $enGec = $enErken->addWeeks(self::MAX_WEEKS_AHEAD);

        if ($hedef->lessThan($enErken) || $hedef->greaterThan($enGec)) {
            return;
        }

        $this->weekStart = $hedef->toDateString();
        $this->message = '';
        $this->loadSelection();
    }

    /** Kaydedilmis secimi forma yukler. */
    private function loadSelection(): void
    {
        $this->selected = [];

        $week = WorkWeek::query()->whereDate('starts_on', $this->weekStart)->first();

        if (! $week) {
            return;
        }

        $rows = StaffAvailability::query()
            ->where('work_week_id', $week->id)
            ->where('user_id', Auth::id())
            ->get(['date', 'hour']);

        foreach ($rows as $row) {
            $this->selected[$this->key($row->date->toDateString(), $row->hour)] = true;
        }
    }

    // ------------------------------------------------------------ secimler

    public function toggle(string $date, int $hour): void
    {
        if (! $this->isEditable()) {
            return;
        }

        // Gelen gun/saat DOGRULANIR: Livewire metodu tarayicidan
        // cagrilabiliyor, ekranda olmayan bir kutu gonderilebilir.
        if (! in_array($hour, $this->hoursFor($date), true)) {
            return;
        }

        $key = $this->key($date, $hour);

        if (isset($this->selected[$key])) {
            unset($this->selected[$key]);

            return;
        }

        $this->selected[$key] = true;
    }

    /** Gunun tamami: hepsi seciliyse temizler, degilse hepsini secer. */
    public function toggleDay(string $date): void
    {
        if (! $this->isEditable()) {
            return;
        }

        $hours = $this->hoursFor($date);

        if ($hours === []) {
            return;
        }

        $hepsiSecili = ! collect($hours)->contains(
            fn (int $hour): bool => ! isset($this->selected[$this->key($date, $hour)])
        );

        foreach ($hours as $hour) {
            $key = $this->key($date, $hour);

            if ($hepsiSecili) {
                unset($this->selected[$key]);

                continue;
            }

            $this->selected[$key] = true;
        }
    }

    public function save(): void
    {
        $this->authorize('availability.declare');

        $week = WorkWeek::forWeekOf($this->weekStart);

        if (! $week->status->acceptsAvailability()) {
            $this->message = 'Bu haftanın çizelgesi yayınlandı, artık değiştirilemez.';

            return;
        }

        $rows = [];

        foreach ($week->dates() as $date) {
            foreach ($this->hoursFor($date) as $hour) {
                if (! isset($this->selected[$this->key($date, $hour)])) {
                    continue;
                }

                $rows[] = [
                    'work_week_id' => $week->id,
                    'user_id' => Auth::id(),
                    'date' => $date,
                    'hour' => $hour,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        /*
         * Sil-yeniden yaz. Fark hesaplamak (hangisi eklendi, hangisi
         * cikti) daha az satir yazardi ama iki kat kod ve bir kat daha
         * fazla hata ihtimali demekti; bir kisinin bir haftalik beyani
         * en fazla birkac yuz satir.
         */
        DB::transaction(function () use ($week, $rows): void {
            StaffAvailability::query()
                ->where('work_week_id', $week->id)
                ->where('user_id', Auth::id())
                ->delete();

            foreach (array_chunk($rows, 200) as $chunk) {
                StaffAvailability::insert($chunk);
            }

            StaffWeekResponse::record($week->id, (int) Auth::id());
        });

        $this->message = $rows === []
            ? 'Bu hafta için hiç boş saat işaretlemedin. Çizelgeye girmeyeceksin.'
            : count($rows).' saat kaydedildi.';
    }

    /**
     * "Bu hafta hiç müsait değilim" - sıfır saatlik GEÇERLI bir cevap.
     *
     * Bu dugme olmasaydi sinav haftasindaki kisi isaretleyecek saat
     * bulamadigi icin panele bir daha hic giremezdi: cikisi olmayan
     * bir kapi. Ayrica sistemin "cevap vermedi" ile "sifir saat
     * verdi" arasini ayirmasi zaten gerekiyordu - hatirlatma maili
     * aksi halde gercekten musait olmayana da gidiyor.
     */
    public function saveNone(): void
    {
        $this->authorize('availability.declare');

        $week = WorkWeek::forWeekOf($this->weekStart);

        if (! $week->status->acceptsAvailability()) {
            $this->message = 'Bu haftanın çizelgesi yayınlandı, artık değiştirilemez.';

            return;
        }

        DB::transaction(function () use ($week): void {
            StaffAvailability::query()
                ->where('work_week_id', $week->id)
                ->where('user_id', Auth::id())
                ->delete();

            StaffWeekResponse::record($week->id, (int) Auth::id());
        });

        $this->selected = [];
        $this->message = 'Bu hafta müsait olmadığın kaydedildi. Çizelgeye girmeyeceksin.';
    }

    // ----------------------------------------------------------- yardimci

    private function key(string $date, int $hour): string
    {
        return $date.' '.$hour;
    }

    /**
     * O gun isaretlenebilecek saatler.
     *
     * Cizelgenin kendisi hesaba katilmadan, merkezin TABAN acik
     * saatleri. Kapali bir saati isaretletmenin anlami yok: o saatte
     * nobet de olusmayacak.
     *
     * @return array<int, int>
     */
    private function hoursFor(string $date): array
    {
        return app(AvailabilityService::class)->baseOpenHours($date);
    }

    private function week(): WorkWeek
    {
        return WorkWeek::query()->whereDate('starts_on', $this->weekStart)->first()
            ?? new WorkWeek(['starts_on' => $this->weekStart, 'status' => WorkWeekStatus::Collecting]);
    }

    private function isEditable(): bool
    {
        return $this->week()->status->acceptsAvailability();
    }

    public function render(): View
    {
        $this->authorize('availability.declare');

        $week = $this->week();
        $gunler = [];

        foreach ($week->dates() as $date) {
            $day = CarbonImmutable::parse($date);
            $hours = $this->hoursFor($date);

            $gunler[] = [
                'date' => $date,
                'name' => $day->translatedFormat('l'),
                'num' => $day->translatedFormat('d M'),
                'past' => $day->endOfDay()->isPast(),
                'hours' => $hours,
                'picked' => count(array_filter(
                    $hours,
                    fn (int $hour): bool => isset($this->selected[$this->key($date, $hour)]),
                )),
            ];
        }

        return view('livewire.admin.availability.index', [
            'week' => $week,
            'days' => $gunler,
            'editable' => $this->isEditable(),
            'total' => count($this->selected),
            'locked' => $this->locked(),
        ]);
    }
}
