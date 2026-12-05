<?php

namespace Tests\Feature;

use App\Enums\SwapStatus;
use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Exceptions\ShiftSwapException;
use App\Models\ActivityLog;
use App\Models\OpeningHour;
use App\Models\ShiftAssignment;
use App\Models\ShiftSwapRequest;
use App\Models\User;
use App\Models\WorkWeek;
use App\Notifications\ShiftSwapRequested;
use App\Notifications\ShiftSwapResolved;
use App\Services\AvailabilityService;
use App\Services\ShiftSwapService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Nobet devri ve takasi.
 *
 * Burasi tam anlamiyla bir is yeri degil; ekip zaten nobeti olmadigi
 * saatlerde de gelip oynuyor. Bu yuzden takas yonetici onayi
 * istemiyor - iki kisi kendi arasinda anlasiyor. Sistemin tek isi
 * cizelgenin tutarli kalmasi.
 *
 * Testlerin agirligi REDDEDILEN durumlarda: takas serbest oldugu icin
 * tek guvence kurallarin dogru yerde durmasi.
 */
class ShiftSwapTest extends TestCase
{
    use RefreshDatabase;

    private WorkWeek $week;

    private ShiftSwapService $swaps;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);

        Notification::fake();

        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                ['opens_hour' => 10, 'closes_hour' => 14, 'is_closed' => false],
            );
        }

        // Hafta GELECEKTE: takas yalnizca gelecek saatler icin
        // yapilabiliyor, dolayisiyla gecmis bir hafta uzerinde
        // hicbir kural olculemezdi.
        CarbonImmutable::setTestNow('2027-01-04 09:00');

        $this->week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        $this->week->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);

        $this->swaps = app(ShiftSwapService::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function staff(string $name, bool $active = true): User
    {
        return User::factory()->create([
            'role' => UserRole::Moderator,
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    private function shift(User $user, string $date, int $hour): ShiftAssignment
    {
        return ShiftAssignment::create([
            'work_week_id' => $this->week->id,
            'user_id' => $user->id,
            'date' => $date,
            'hour' => $hour,
        ]);
    }

    // --------------------------------------------------------------- devir

    public function test_devir_teklifi_karsi_tarafa_bildirim_gonderir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);

        $this->assertSame(SwapStatus::Pending, $request->status);
        $this->assertNull($request->target_assignment_id);
        $this->assertFalse($request->isSwap());

        Notification::assertSentTo($veli, ShiftSwapRequested::class);
    }

    public function test_kabul_edilen_devirde_saat_el_degistirir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->accept($request->fresh(), $veli);

        $this->assertSame($veli->id, $nobet->fresh()->user_id);
        $this->assertSame(SwapStatus::Accepted, $request->fresh()->status);

        // Teklifi ACAN haberdar edilmeli: kabul bekledigi seydi.
        Notification::assertSentTo($ali, ShiftSwapResolved::class);
    }

    public function test_kabul_edilen_takasta_iki_saat_yer_degistirir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $alininki = $this->shift($ali, '2027-01-11', 10);
        $velininki = $this->shift($veli, '2027-01-12', 13);

        $request = $this->swaps->request($alininki, $ali, $veli, $velininki);
        $this->swaps->accept($request->fresh(), $veli);

        $this->assertSame($veli->id, $alininki->fresh()->user_id);
        $this->assertSame($ali->id, $velininki->fresh()->user_id);
    }

    /**
     * Takas MERKEZIN ACIK SAATLERINI DEGISTIRMEZ.
     *
     * Bu modulun en onemli ozelligi: sorumlunun kim oldugu degisiyor,
     * saatin dolu olup olmadigi degismiyor. Degisseydi takas yuzunden
     * bir ogrencinin almis oldugu randevu gecersiz saatte kalirdi.
     */
    public function test_takas_randevu_saatlerini_degistirmez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $alininki = $this->shift($ali, '2027-01-11', 10);
        $velininki = $this->shift($veli, '2027-01-12', 13);

        $once = [
            '2027-01-11' => (new AvailabilityService)->openHours('2027-01-11'),
            '2027-01-12' => (new AvailabilityService)->openHours('2027-01-12'),
        ];

        $request = $this->swaps->request($alininki, $ali, $veli, $velininki);
        $this->swaps->accept($request->fresh(), $veli);

        $sonra = [
            '2027-01-11' => (new AvailabilityService)->openHours('2027-01-11'),
            '2027-01-12' => (new AvailabilityService)->openHours('2027-01-12'),
        ];

        $this->assertSame($once, $sonra);
    }

    public function test_kabul_activity_loga_yazilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->accept($request->fresh(), $veli);

        $log = ActivityLog::where('action', 'shift.swapped')->first();

        $this->assertNotNull($log);
        $this->assertSame($veli->id, $log->user_id);
        $this->assertSame($ali->id, $log->meta['from']);
        $this->assertSame($veli->id, $log->meta['to']);
    }

    // ------------------------------------------------------------ redler

    public function test_baskasinin_nobeti_teklif_edilemez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $can = $this->staff('Can');
        $velininki = $this->shift($veli, '2027-01-11', 10);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($velininki, $ali, $can);
    }

    public function test_yayinlanmamis_haftada_takas_yapilamaz(): void
    {
        $this->week->update(['status' => WorkWeekStatus::Draft, 'published_at' => null]);

        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet->fresh(), $ali, $veli);
    }

    /**
     * Gecmis saat takas edilemez.
     *
     * Edilebilseydi "o nobete gitmedim ama baskasinin ustune yazdim"
     * mumkun olurdu; cizelgenin gecmisi de bir kayit.
     */
    public function test_gecmis_saat_takas_edilemez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $gecmisHafta = WorkWeek::forWeekOf(CarbonImmutable::parse('2026-12-28'));
        $gecmisHafta->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);

        $nobet = ShiftAssignment::create([
            'work_week_id' => $gecmisHafta->id,
            'user_id' => $ali->id,
            'date' => '2026-12-28',
            'hour' => 10,
        ]);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet, $ali, $veli);
    }

    public function test_kendine_teklif_gonderilemez(): void
    {
        $ali = $this->staff('Ali');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet, $ali, $ali);
    }

    public function test_askiya_alinmis_personele_devredilemez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli', active: false);
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet, $ali, $veli);
    }

    public function test_ogrenciye_devredilemez(): void
    {
        $ali = $this->staff('Ali');
        $ogrenci = User::factory()->create(['role' => UserRole::Student]);
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet, $ali, $ogrenci);
    }

    /** Karsilik gosterilen saat gercekten o kisinin olmali. */
    public function test_karsi_saat_baska_birine_aitse_reddedilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $can = $this->staff('Can');

        $alininki = $this->shift($ali, '2027-01-11', 10);
        $caninki = $this->shift($can, '2027-01-12', 13);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($alininki, $ali, $veli, $caninki);
    }

    public function test_ayni_nobet_icin_ikinci_teklif_acilamaz(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $can = $this->staff('Can');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $this->swaps->request($nobet, $ali, $veli);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->request($nobet->fresh(), $ali, $can);
    }

    public function test_teklifi_yalnizca_hedef_kisi_cevaplar(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $can = $this->staff('Can');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->accept($request->fresh(), $can);
    }

    /**
     * Carpisma: karsi tarafin o saatte zaten nobeti var.
     *
     * Veritabani kisiti bunu teknik bir hata olarak dondururdu;
     * kullaniciya anlasilir bir cumle soylemek daha dogru.
     */
    public function test_ayni_saatte_zaten_nobeti_olan_kisi_devralamaz(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $alininki = $this->shift($ali, '2027-01-11', 10);
        $this->shift($veli, '2027-01-11', 10);

        $request = $this->swaps->request($alininki, $ali, $veli);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->accept($request->fresh(), $veli);
    }

    public function test_carpisan_teklif_reddedilince_cizelge_bozulmaz(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');

        $alininki = $this->shift($ali, '2027-01-11', 10);
        $velininki = $this->shift($veli, '2027-01-11', 10);

        $request = $this->swaps->request($alininki, $ali, $veli);

        try {
            $this->swaps->accept($request->fresh(), $veli);
        } catch (ShiftSwapException) {
            // beklenen
        }

        $this->assertSame($ali->id, $alininki->fresh()->user_id);
        $this->assertSame($veli->id, $velininki->fresh()->user_id);
        $this->assertSame(SwapStatus::Pending, $request->fresh()->status);
    }

    // ------------------------------------------------------- red ve iptal

    public function test_reddedilen_teklifte_saat_el_degistirmez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->decline($request->fresh(), $veli);

        $this->assertSame($ali->id, $nobet->fresh()->user_id);
        $this->assertSame(SwapStatus::Declined, $request->fresh()->status);

        Notification::assertSentTo($ali, ShiftSwapResolved::class);
    }

    public function test_teklifi_acan_geri_cekebilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->cancel($request->fresh(), $ali);

        $this->assertSame(SwapStatus::Cancelled, $request->fresh()->status);
    }

    public function test_hedef_kisi_teklifi_geri_cekemez(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->cancel($request->fresh(), $veli);
    }

    public function test_cevaplanmis_teklif_yeniden_cevaplanamaz(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $request = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->decline($request->fresh(), $veli);

        $this->expectException(ShiftSwapException::class);

        $this->swaps->accept($request->fresh(), $veli);
    }

    public function test_geri_cekilen_teklifin_yerine_yenisi_acilabilir(): void
    {
        $ali = $this->staff('Ali');
        $veli = $this->staff('Veli');
        $can = $this->staff('Can');
        $nobet = $this->shift($ali, '2027-01-11', 10);

        $ilk = $this->swaps->request($nobet, $ali, $veli);
        $this->swaps->cancel($ilk->fresh(), $ali);

        $ikinci = $this->swaps->request($nobet->fresh(), $ali, $can);

        $this->assertSame(SwapStatus::Pending, $ikinci->status);
        $this->assertSame(2, ShiftSwapRequest::count());
    }
}
