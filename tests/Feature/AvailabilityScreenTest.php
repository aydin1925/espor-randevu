<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Livewire\Admin\Availability\Index as AvailabilityIndex;
use App\Models\OpeningHour;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\WorkWeek;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * "Bos saatlerim" ekrani.
 *
 * Musaitlik kalici bir ayar degil, HAFTAYA ozel bir beyan: ders
 * programi her donem degisiyor. Testlerin bir kismi tam bunu olcuyor -
 * bir haftaya girilen saatin baska haftaya tasinmamasi.
 */
class AvailabilityScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);

        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                ['opens_hour' => 10, 'closes_hour' => 14, 'is_closed' => false],
            );
        }

        CarbonImmutable::setTestNow('2027-01-06 09:00'); // carsamba
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => UserRole::Moderator]);
    }

    // ------------------------------------------------------------- kapi

    public function test_ogrenci_ekrani_acamaz(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/panel/musaitlik')->assertForbidden();
    }

    public function test_askiya_alinmis_personel_ekrani_acamaz(): void
    {
        $suspended = User::factory()->create([
            'role' => UserRole::Moderator,
            'is_active' => false,
        ]);

        $this->actingAs($suspended)->get('/panel/musaitlik')->assertForbidden();
    }

    public function test_personel_ekrani_acabilir(): void
    {
        $this->actingAs($this->staff())->get('/panel/musaitlik')->assertOk();
    }

    // --------------------------------------------------------- varsayilan

    /**
     * Varsayilan GELECEK hafta.
     *
     * Bu haftanin cizelgesi cogunlukla yayinlanmis oluyor; ekrani
     * acan kisinin doldurmasi gereken hafta bir sonraki.
     */
    public function test_varsayilan_hafta_gelecek_hafta(): void
    {
        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->assertSet('weekStart', '2027-01-11');
    }

    public function test_gecmis_haftaya_gidilemez(): void
    {
        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->call('goToWeek', -1)   // bu hafta: izinli
            ->assertSet('weekStart', '2027-01-04')
            ->call('goToWeek', -1)   // gecen hafta: engelli
            ->assertSet('weekStart', '2027-01-04');
    }

    public function test_cok_ileri_haftaya_gidilemez(): void
    {
        $component = Livewire::actingAs($this->staff())->test(AvailabilityIndex::class);

        // Bu hafta 2027-01-04; en fazla uc hafta ileri, yani 2027-01-25.
        $component->call('goToWeek', 1)->assertSet('weekStart', '2027-01-18');
        $component->call('goToWeek', 1)->assertSet('weekStart', '2027-01-25');
        $component->call('goToWeek', 1)->assertSet('weekStart', '2027-01-25');
    }

    // ------------------------------------------------------------ secim

    public function test_secilen_saatler_kaydedilir(): void
    {
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->call('toggle', '2027-01-11', 12)
            ->call('save');

        $rows = StaffAvailability::where('user_id', $staff->id)->get();

        $this->assertCount(2, $rows);
        $this->assertEqualsCanonicalizing([10, 12], $rows->pluck('hour')->all());
    }

    public function test_ikinci_tiklama_secimi_kaldirir(): void
    {
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->call('toggle', '2027-01-11', 10)
            ->call('save');

        $this->assertSame(0, StaffAvailability::where('user_id', $staff->id)->count());
    }

    /**
     * Kapali saat isaretlenemez.
     *
     * Livewire metodu tarayicidan cagrilabiliyor: ekranda olmayan bir
     * kutu gonderilebilir. Merkez 10-14 acik, 20:00 diye bir kutu yok.
     */
    public function test_kapali_saat_isaretlenemez(): void
    {
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 20)
            ->call('save');

        $this->assertSame(0, StaffAvailability::where('user_id', $staff->id)->count());
    }

    public function test_gunun_tamami_tek_hamlede_secilir_ve_temizlenir(): void
    {
        $staff = $this->staff();

        $component = Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggleDay', '2027-01-11')
            ->call('save');

        // 10, 11, 12, 13 - kapanis saati dahil degil.
        $this->assertSame(4, StaffAvailability::where('user_id', $staff->id)->count());

        $component->call('toggleDay', '2027-01-11')->call('save');

        $this->assertSame(0, StaffAvailability::where('user_id', $staff->id)->count());
    }

    /** Kaydet sil-yeniden yaz: cikarilan saat gercekten silinmeli. */
    public function test_kaydet_eski_secimi_siler(): void
    {
        $staff = $this->staff();

        $component = Livewire::actingAs($staff)->test(AvailabilityIndex::class);

        $component->call('toggle', '2027-01-11', 10)
            ->call('toggle', '2027-01-11', 11)
            ->call('save');

        $component->call('toggle', '2027-01-11', 10)->call('save');

        $rows = StaffAvailability::where('user_id', $staff->id)->get();

        $this->assertCount(1, $rows);
        $this->assertSame(11, $rows->first()->hour);
    }

    public function test_kaydedilmis_secim_ekrani_acarken_geri_yuklenir(): void
    {
        $staff = $this->staff();

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 13)
            ->call('save');

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->assertSet('selected', ['2027-01-11 13' => true]);
    }

    /**
     * Beyan HAFTAYA ozel.
     *
     * Tasinsaydi kimse guncellemezdi ve cizelge gecen donemin ders
     * programiyla uretilirdi.
     */
    public function test_bir_haftanin_beyani_diger_haftaya_tasinmaz(): void
    {
        $staff = $this->staff();

        $component = Livewire::actingAs($staff)->test(AvailabilityIndex::class);

        $component->call('toggle', '2027-01-11', 10)->call('save');

        $component->call('goToWeek', 1)->assertSet('selected', []);
    }

    public function test_baska_kisinin_beyani_gorunmez(): void
    {
        $ali = $this->staff();
        $veli = $this->staff();

        Livewire::actingAs($ali)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->call('save');

        Livewire::actingAs($veli)
            ->test(AvailabilityIndex::class)
            ->assertSet('selected', []);
    }

    // ----------------------------------------------------------- kilit

    /**
     * Yayinlanmis hafta artik degistirilemez.
     *
     * Degistirilebilseydi cizelge uretildikten SONRA girilen saat
     * hicbir ise yaramaz, ama kisi girdigini sanirdi.
     */
    public function test_yayinlanmis_hafta_degistirilemez(): void
    {
        $staff = $this->staff();

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        $week->update(['status' => WorkWeekStatus::Published, 'published_at' => now()]);

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->assertSet('selected', [])
            ->call('save')
            ->assertSee('yayınlandı');

        $this->assertSame(0, StaffAvailability::where('user_id', $staff->id)->count());
    }

    public function test_taslak_hafta_hala_degistirilebilir(): void
    {
        $staff = $this->staff();

        $week = WorkWeek::forWeekOf(CarbonImmutable::parse('2027-01-11'));
        $week->update(['status' => WorkWeekStatus::Draft]);

        Livewire::actingAs($staff)
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->call('save');

        $this->assertSame(1, StaffAvailability::where('user_id', $staff->id)->count());
    }

    /**
     * Hafta kaydi ihtiyac aninda dogmali.
     *
     * Ekrani acmak satir yaratmasin: kimsenin doldurmadigi haftalar
     * icin bos kayit birikmesin.
     */
    public function test_ekrani_acmak_hafta_kaydi_olusturmaz(): void
    {
        Livewire::actingAs($this->staff())->test(AvailabilityIndex::class);

        $this->assertSame(0, WorkWeek::count());
    }

    public function test_kaydetmek_hafta_kaydini_olusturur(): void
    {
        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->call('toggle', '2027-01-11', 10)
            ->call('save');

        $this->assertSame(1, WorkWeek::count());
        $this->assertSame(WorkWeekStatus::Collecting, WorkWeek::first()->status);
    }
}
