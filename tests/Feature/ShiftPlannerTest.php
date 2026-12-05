<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Models\OpeningHour;
use App\Models\Setting;
use App\Models\ShiftAssignment;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\ShiftSchedulePublished;
use App\Services\AvailabilityService;
use App\Services\ShiftPlanner;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Nobet cizelgesini ureten algoritma.
 *
 * Merkezde calisan herkes ogrenci; kimse her saat musait degil. Cizelge
 * "kim gelecek" degil "su saatte acmaktan kim sorumlu" sorusunu
 * cevapliyor, ve sorumlusu olmayan saat randevuya kapali kaliyor.
 *
 * Testler cogunlukla DAGILIMI olcuyor, atamanin varligini degil: yanlis
 * cizelge genelde "eksik" degil "adaletsiz" oluyor ve bu goze
 * carpmiyor.
 */
class ShiftPlannerTest extends TestCase
{
    use RefreshDatabase;

    private WorkWeek $week;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);

        Notification::fake();

        // Merkez her gun yalnizca 10:00-14:00 acik: dort saatlik kisa
        // bir hafta, dagilimi elle sayabilmek icin.
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                ['opens_hour' => 10, 'closes_hour' => 14, 'is_closed' => false],
            );
        }

        $this->week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-04')); // pazartesi
    }

    private function staff(string $name): User
    {
        return User::factory()->create(['role' => UserRole::Moderator, 'name' => $name]);
    }

    /** @param array<int, int> $hours */
    private function free(User $user, string $date, array $hours): void
    {
        foreach ($hours as $hour) {
            StaffAvailability::create([
                'work_week_id' => $this->week->id,
                'user_id' => $user->id,
                'date' => $date,
                'hour' => $hour,
            ]);
        }
    }

    private function plan(): array
    {
        return app(ShiftPlanner::class)->generate($this->week->refresh());
    }

    /** @return array<string, int> isim => atanan saat */
    private function loadByName(): array
    {
        return ShiftAssignment::with('user')
            ->get()
            ->groupBy(fn (ShiftAssignment $a): string => $a->user->name)
            ->map(fn ($rows): int => $rows->count())
            ->all();
    }

    // --------------------------------------------------------- temel akis

    public function test_bos_saat_girilmemisse_hic_atama_olmaz(): void
    {
        $sonuc = $this->plan();

        $this->assertSame(0, $sonuc['assigned']);

        // 7 gun x 4 saat, hepsi sahipsiz.
        $this->assertCount(28, $sonuc['uncovered']);
    }

    public function test_tek_kisi_bos_saatlerinin_hepsinden_sorumlu_olur(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10, 11]);

        $sonuc = $this->plan();

        $this->assertSame(2, $sonuc['assigned']);
        $this->assertSame(['Ali' => 2], $this->loadByName());
    }

    /** Uretim saf olmali: iki kez calistirmak satirlari ikiye katlamasin. */
    public function test_yeniden_uretmek_eskisini_siler(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10, 11]);

        $this->plan();
        $this->plan();

        $this->assertSame(2, ShiftAssignment::count());
    }

    public function test_uretim_haftayi_taslaga_alir(): void
    {
        $this->assertSame(WorkWeekStatus::Collecting, $this->week->status);

        $this->plan();

        $this->assertSame(WorkWeekStatus::Draft, $this->week->refresh()->status);
        $this->assertNotNull($this->week->generated_at);
    }

    // ------------------------------------------------------------ dagilim

    /**
     * Ayni saatte iki kisi bossa yalnizca BIRI sorumlu olur.
     *
     * "Boş olan herkes sorumlu" secenegi tartisildi ve birakildi:
     * herkesin sorumlu oldugu saat pratikte kimsenin sorumlu olmadigi
     * saat.
     */
    public function test_bir_saate_varsayilan_olarak_tek_kisi_yazilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10]);
        $this->free($veli, '2027-01-04', [10]);

        $this->plan();

        $this->assertSame(1, ShiftAssignment::where('date', '2027-01-04')->where('hour', 10)->count());
    }

    public function test_yuk_adaylar_arasinda_dengelenir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        // Ikisi de ayni dort saatte bos: 2-2 bolunmeli.
        $this->free($ali, '2027-01-04', [10, 11, 12, 13]);
        $this->free($veli, '2027-01-04', [10, 11, 12, 13]);

        $this->plan();

        $this->assertSame(['Ali' => 2, 'Veli' => 2], $this->loadByName());
    }

    /**
     * ISIN CAN ALICI YERI.
     *
     * Ali hafta boyunca bos; Veli yalnizca pazartesi 13:00'te bos.
     * Haftayi bastan sona yuruyen bir algoritma pazartesi 10-11-12'yi
     * Ali'ye verir, 13:00'e geldiginde Ali'nin yuku 3, Veli'nin 0
     * oldugu icin saati Veli'ye verir - buraya kadar dogru.
     *
     * Asil fark sonraki gunlerde degil, su senaryoda ortaya cikiyor:
     * kit saati ONCE dagitmak, Veli'nin yukunu daha ilk adimda sayiyor
     * ve kalan saatler buna gore dengeleniyor. Test ikisinin de dogru
     * sonuca ulastigini degil, kit saatin sahipsiz KALMADIGINI ve
     * Veli'ye gittigini sabitliyor.
     */
    public function test_tek_adayi_olan_saat_o_adaya_gider(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10, 11, 12]);
        $this->free($veli, '2027-01-04', [13]);

        $this->plan();

        $saat13 = ShiftAssignment::where('date', '2027-01-04')->where('hour', 13)->sole();

        $this->assertSame($veli->id, $saat13->user_id);
        $this->assertSame(['Ali' => 3, 'Veli' => 1], $this->loadByName());
    }

    /**
     * Mecburi saat sahibine gider ve yuku TOPLAMA sayilir.
     *
     * Veli pazartesinin dort saatinde de bos, ustelik sali 10:00'da tek
     * aday. Sali once dagitiliyor (secenek sayisi 1), yani Veli'nin
     * yuku pazartesi bolusulmeden once 1 oluyor.
     *
     * Kimin 3 kimin 2 alacagi SABITLENMIYOR: bes saat iki kisiye zaten
     * 3-2 bolunur ve hangisinin 3 aldigi bitisiklik kuraliyla
     * degisebilir. Sabitlenen iki sey var - mecburi saat sahipsiz
     * kalmiyor, ve fark bire siginiyor.
     */
    public function test_mecburi_saat_sahibine_gider_ve_toplama_sayilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10, 11, 12, 13]);
        $this->free($veli, '2027-01-04', [10, 11, 12, 13]);
        $this->free($veli, '2027-01-05', [10]);

        $this->plan();

        $mecburi = ShiftAssignment::where('date', '2027-01-05')->where('hour', 10)->sole();
        $this->assertSame($veli->id, $mecburi->user_id);

        $yukler = array_values($this->loadByName());
        sort($yukler);

        $this->assertSame([2, 3], $yukler);
    }

    /**
     * Ayni musaitligi bildiren kisiler arasinda fark en fazla bir saat.
     *
     * Olculebilir adalet olcutu bu. "Herkes esit saat alsin" mumkun
     * degil - az saat bildiren az alir, almali da. Ama AYNI seyi
     * bildiren iki kisinin arasinda fark acilmasi algoritmanin hatasi
     * olurdu.
     */
    public function test_ayni_musaitlikteki_kisiler_esit_yuk_alir(): void
    {
        $ekip = [$this->staff('Ali'), $this->staff('Veli'), $this->staff('Can')];

        foreach ($ekip as $kisi) {
            foreach ($this->week->dates() as $gun) {
                $this->free($kisi, $gun, [10, 11, 12, 13]);
            }
        }

        $this->plan();

        $yukler = array_values($this->loadByName());

        // 7 gun x 4 saat = 28 saat, uc kisi: 10-9-9.
        $this->assertSame(28, array_sum($yukler));
        $this->assertLessThanOrEqual(1, max($yukler) - min($yukler));
    }

    /**
     * Kimse bildirmedigi bir saatten sorumlu tutulamaz.
     *
     * Dengeleme ugruna "su saat bos kalmasin" deyip birine atamak
     * sistemin guvenilirligini bitirirdi: bir kez bildirmedigi saate
     * yazilan kisi bir daha forma bakmaz.
     */
    public function test_bildirilmeyen_saate_kimse_yazilmaz(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10, 11]);
        $this->free($veli, '2027-01-04', [12]);

        $this->plan();

        foreach (ShiftAssignment::all() as $atama) {
            $this->assertDatabaseHas('staff_availabilities', [
                'user_id' => $atama->user_id,
                'hour' => $atama->hour,
            ]);
        }

        // 13:00 iki kisinin de bildirmedigi saat: sahipsiz kalmali.
        $this->assertSame(0, ShiftAssignment::where('hour', 13)->count());
    }

    /**
     * Esit yuklu adaylar arasinda bitisik saati olan tercih ediliyor:
     * kisi kampuse iki kez gelmesin.
     */
    public function test_bitisik_saat_tercih_edilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        // Ali yalnizca 10:00'da bos - o saat ona gider (tek aday).
        // 11:00'de ikisi de bos ve yukler 1-0; Veli daha az yuklu
        // oldugu icin 11:00 Veli'ye gider. 12:00'de yukler 1-1 ve
        // bitisik kurali devreye girer: 11:00 Veli'de oldugu icin
        // 12:00 de Veli'nin olur, Ali'ye ikinci bir gun yazilmaz.
        $this->free($ali, '2027-01-04', [10, 11, 12]);
        $this->free($veli, '2027-01-04', [11, 12]);

        $this->plan();

        $saatler = ShiftAssignment::where('date', '2027-01-04')
            ->orderBy('hour')
            ->with('user')
            ->get()
            ->mapWithKeys(fn (ShiftAssignment $a): array => [$a->hour => $a->user->name])
            ->all();

        $this->assertSame(['Ali', 'Veli', 'Veli'], array_values($saatler));
    }

    public function test_ayni_girdi_ayni_cizelgeyi_uretir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10, 11, 12, 13]);
        $this->free($veli, '2027-01-04', [10, 11, 12, 13]);

        $this->plan();
        $ilk = ShiftAssignment::orderBy('hour')->pluck('user_id')->all();

        $this->plan();
        $ikinci = ShiftAssignment::orderBy('hour')->pluck('user_id')->all();

        $this->assertSame($ilk, $ikinci);
    }

    // ------------------------------------------------------------- ayarlar

    public function test_saat_basina_en_az_kisi_ayari_uygulanir(): void
    {
        Setting::put('min_staff_per_hour', 2);

        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10]);
        $this->free($veli, '2027-01-04', [10]);

        $this->plan();

        $this->assertSame(2, ShiftAssignment::where('hour', 10)->count());
    }

    /** Iki kisi isteniyor ama bir kisi varsa saat yine de acik kalir. */
    public function test_yeterli_kisi_yoksa_olan_kadari_yazilir(): void
    {
        Setting::put('min_staff_per_hour', 2);

        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10]);

        $sonuc = $this->plan();

        $this->assertSame(1, ShiftAssignment::where('hour', 10)->count());
        $this->assertSame(1, $sonuc['assigned']);
    }

    // -------------------------------------------------------------- disari

    /**
     * Askiya alinmis personel cizelgeye girmez.
     *
     * Girseydi o saat dolu gorunur, randevuya acik kalir ama kimse
     * gelmezdi - saatin kapali olmasindan daha kotu bir sonuc.
     */
    public function test_askiya_alinmis_personel_cizelgeye_girmez(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10, 11]);

        $ali->update(['is_active' => false]);

        $sonuc = $this->plan();

        $this->assertSame(0, $sonuc['assigned']);
    }

    public function test_ogrencinin_bildirimi_dikkate_alinmaz(): void
    {
        $ogrenci = User::factory()->create(['role' => UserRole::Student, 'name' => 'Öğrenci']);
        $this->free($ogrenci, '2027-01-04', [10, 11]);

        $this->assertSame(0, $this->plan()['assigned']);
    }

    /** Merkezin kapali oldugu saate nobetci yazilmaz. */
    public function test_calisma_saati_disina_nobet_yazilmaz(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [8, 9, 10]);

        $this->plan();

        $this->assertSame([10], ShiftAssignment::pluck('hour')->all());
    }

    public function test_yayinlanmis_hafta_yeniden_uretilemez(): void
    {
        $this->week->update(['status' => WorkWeekStatus::Published]);

        $this->expectException(\RuntimeException::class);

        $this->plan();
    }

    // ------------------------------------------------- randevuya etkisi

    /**
     * Taslak cizelge randevu saatlerini DARALTMAZ.
     *
     * Yoneticinin henuz bakmadigi bir cizelgenin merkezi kapatmasi,
     * sessiz ve sebebi gorunmeyen bir kapanis olurdu.
     */
    public function test_taslak_cizelge_randevu_saatlerini_daraltmaz(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10]);

        $this->plan();

        $this->assertSame([10, 11, 12, 13], (new AvailabilityService)->openHours('2027-01-04'));
    }

    public function test_yayinlanan_cizelge_randevu_saatlerini_daraltir(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10, 11]);

        $this->plan();
        app(ShiftPlanner::class)->publish($this->week->refresh(), $this->staff('Yönetici'));

        $this->assertSame([10, 11], (new AvailabilityService)->openHours('2027-01-04'));
    }

    /** Hafta yayinda ama o gun kimse nobetci degilse gun tamamen kapali. */
    public function test_nobetcisi_olmayan_gun_kapali(): void
    {
        $ali = $this->staff('Ali');
        $this->free($ali, '2027-01-04', [10]);

        $this->plan();
        app(ShiftPlanner::class)->publish($this->week->refresh(), $this->staff('Yönetici'));

        $this->assertSame([], (new AvailabilityService)->openHours('2027-01-05'));
    }

    /**
     * Yayinlanmis hafta YOKSA cizelge hic devreye girmez.
     *
     * Guvenlik agi: kimse formu doldurmadi diye merkez kilitlenmesin.
     */
    public function test_cizelgesi_olmayan_hafta_eski_duzenle_calisir(): void
    {
        $this->assertSame(
            [10, 11, 12, 13],
            (new AvailabilityService)->openHours('2027-02-15'),
        );
    }

    public function test_yayinlamak_nobetcilere_bildirim_gonderir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $this->free($ali, '2027-01-04', [10, 11]);
        $this->free($veli, '2027-01-05', [10]);

        $this->plan();
        app(ShiftPlanner::class)->publish($this->week->refresh(), $this->staff('Yönetici'));

        Notification::assertSentTo($ali, ShiftSchedulePublished::class);
        Notification::assertSentTo($veli, ShiftSchedulePublished::class);
    }

    /** Nobeti olmayana bildirim gitmez. */
    public function test_nobeti_olmayana_bildirim_gitmez(): void
    {
        $ali = $this->staff('Ali');
        $bos = $this->staff('Nöbetsiz');

        $this->free($ali, '2027-01-04', [10]);

        $this->plan();
        app(ShiftPlanner::class)->publish($this->week->refresh(), $this->staff('Yönetici'));

        Notification::assertNotSentTo($bos, ShiftSchedulePublished::class);
    }
}
