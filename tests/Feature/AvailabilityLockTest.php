<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\WorkWeekStatus;
use App\Livewire\Admin\Availability\Index as AvailabilityIndex;
use App\Models\OpeningHour;
use App\Models\StaffAvailability;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bos saatini bildirmeyen personelin panel kilidi.
 *
 * Kural: hatirlatma gonderildikten sonra, taslak uretilene kadar,
 * cevap vermeyen kisi panelde hicbir is yapamaz - randevu onayi
 * dahil. Cizelge bir kisinin degil EKIBIN isi; cevap vermeyen kisi
 * herkesin haftasini bekletiyor.
 *
 * Testlerin agirligi KILIDIN ACILDIGI durumlarda. Bir kilidin
 * tutmasi kolay; tehlikeli olan acilmamasi, cunku o zaman kimse
 * panele giremez ve sistemi kurtaracak ekran da panelin icindedir.
 */
class AvailabilityLockTest extends TestCase
{
    use RefreshDatabase;

    /** Cuma aksami: hatirlatmanin gittigi an. */
    private const NOW = '2027-01-08 20:00';

    /** Cevabi beklenen hafta. */
    private const TARGET = '2027-01-11';

    private WorkWeek $week;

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

        CarbonImmutable::setTestNow(self::NOW);

        $this->week = WorkWeek::forWeekOf(CarbonImmutable::parse(self::TARGET));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function staff(UserRole $role = UserRole::Moderator): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** Hatirlatma gonderilmis sayilir. */
    private function remind(): void
    {
        $this->week->update(['reminded_at' => now()]);
    }

    // ------------------------------------------------------- kilit yokken

    /**
     * Hatirlatma gitmeden kilit yok.
     *
     * Tetikleyici takvim degil veri: zamanlanmis gorev calismadiysa
     * kimse kendisine hic gonderilmemis bir istegin cezasini
     * cekmemeli.
     */
    public function test_hatirlatma_gonderilmeden_panel_acik(): void
    {
        $this->actingAs($this->staff())->get('/panel/randevular')->assertOk();
    }

    public function test_cevap_verenin_paneli_acik(): void
    {
        $user = $this->staff();
        $this->remind();
        StaffWeekResponse::record($this->week->id, $user->id);

        $this->actingAs($user)->get('/panel/randevular')->assertOk();
    }

    /** Taslak uretilince pencere kapanir: cevap vermeyen de girebilir. */
    public function test_taslak_uretilince_kilit_kalkar(): void
    {
        $this->remind();
        $this->week->update(['status' => WorkWeekStatus::Draft]);

        $this->actingAs($this->staff())->get('/panel/randevular')->assertOk();
    }

    /**
     * Pazartesi gelince kilit kendiliginden kalkar.
     *
     * Hedef hafta bir ileri kayiyor ve yeni hedefin hatirlatmasi
     * henuz gonderilmemis oluyor. Taslak uretimi hic calismasa bile
     * kimse haftalarca kilitli kalmiyor - kurtarma ekrani da panelin
     * icinde oldugu icin bu onemli.
     */
    public function test_hafta_ilerleyince_kilit_kendiliginden_kalkar(): void
    {
        $this->remind();
        $user = $this->staff();

        $this->actingAs($user)->get('/panel/randevular')->assertRedirect('/panel/musaitlik');

        // Hedef haftanin pazartesisi: artik "gelecek hafta" bir sonraki.
        CarbonImmutable::setTestNow(self::TARGET.' 09:00');

        // Saat uc gun ileri atlayinca bosta kalma denetimi oturumu
        // kapatiyor (30 dakika). Olculen sey o degil; oturum
        // tazeleniyor ki geriye yalnizca kilit kalsin.
        $this->flushSession();

        $this->actingAs($user)->get('/panel/randevular')->assertOk();
    }

    // -------------------------------------------------------- kilit varken

    /**
     * Randevu onayi dahil hicbir ekran acilmiyor.
     *
     * Kapsam Aydin'in karari: "randevu da onaylanmasin, bu form
     * doldurulmadan baska hicbir is yapilmasin."
     */
    public function test_cevap_vermeyen_hicbir_panel_ekranini_acamaz(): void
    {
        $this->remind();
        $admin = $this->staff(UserRole::SuperAdmin);

        foreach ([
            '/panel/randevular',
            '/panel/cihazlar',
            '/panel/takvim',
            '/panel/duyurular',
            '/panel/geri-bildirimler',
            '/panel/kullanicilar',
            '/panel/ayarlar',
            '/panel/cizelge',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertRedirect('/panel/musaitlik');
        }
    }

    /**
     * Formun kendisi disarida.
     *
     * Kalsaydi kullanici cevaplayacagi sayfaya da giremez ve sonsuz
     * yonlendirme dongusune girerdi.
     */
    public function test_musaitlik_ekrani_kilitliyken_de_acilir(): void
    {
        $this->remind();

        $this->actingAs($this->staff())->get('/panel/musaitlik')->assertOk();
    }

    public function test_yonlendirmede_sebep_yaziyor(): void
    {
        $this->remind();

        $this->actingAs($this->staff())
            ->get('/panel/randevular')
            ->assertSessionHas('status', fn (string $m): bool => str_contains($m, 'boş saatlerini bildirmeden'));
    }

    /** Ogrenci zaten panelde degil: kilit onu ilgilendirmiyor. */
    public function test_ogrenci_kilitten_etkilenmez(): void
    {
        $this->remind();
        $student = User::factory()->create(['role' => UserRole::Student]);

        // Yonlendirme degil, yetkisizlik: kapiyi 'staff' tutuyor.
        $this->actingAs($student)->get('/panel/randevular')->assertForbidden();
        $this->actingAs($student)->get('/randevu')->assertOk();
    }

    public function test_askiya_alinmis_personel_yonlendirilmez(): void
    {
        $this->remind();
        $suspended = User::factory()->create([
            'role' => UserRole::Moderator,
            'is_active' => false,
        ]);

        $this->actingAs($suspended)->get('/panel/randevular')->assertForbidden();
    }

    // ------------------------------------------------------- kilidi acmak

    public function test_saat_kaydetmek_kilidi_acar(): void
    {
        $this->remind();
        $user = $this->staff();

        Livewire::actingAs($user)
            ->test(AvailabilityIndex::class)
            ->assertSet('weekStart', self::TARGET)
            ->call('toggle', self::TARGET, 10)
            ->call('save');

        $this->actingAs($user)->get('/panel/randevular')->assertOk();
    }

    /**
     * "Bu hafta hic musait degilim" de kilidi acar.
     *
     * Bu cikis olmasaydi sinav haftasindaki kisi isaretleyecek saat
     * bulamadigi icin panele bir daha hic giremezdi: cikisi olmayan
     * bir kapi.
     */
    public function test_hic_musait_degilim_kilidi_acar(): void
    {
        $this->remind();
        $user = $this->staff();

        Livewire::actingAs($user)
            ->test(AvailabilityIndex::class)
            ->call('saveNone')
            ->assertSee('müsait olmadığın kaydedildi');

        $this->actingAs($user)->get('/panel/randevular')->assertOk();
        $this->assertSame(0, StaffAvailability::count());
    }

    /** Sifir cevabi onceki isaretleri de siler. */
    public function test_hic_musait_degilim_onceki_saatleri_siler(): void
    {
        $this->remind();
        $user = $this->staff();

        $component = Livewire::actingAs($user)->test(AvailabilityIndex::class);

        $component->call('toggle', self::TARGET, 10)->call('save');
        $this->assertSame(1, StaffAvailability::count());

        $component->call('saveNone');

        $this->assertSame(0, StaffAvailability::count());
        $this->assertSame(1, StaffWeekResponse::count());
    }

    /** Cevap verildikten sonra saatler hala degistirilebilir. */
    public function test_cevap_verdikten_sonra_saatler_degistirilebilir(): void
    {
        $this->remind();
        $user = $this->staff();

        $component = Livewire::actingAs($user)->test(AvailabilityIndex::class);

        $component->call('saveNone');
        $component->call('toggle', self::TARGET, 11)->call('save');

        $this->assertSame(1, StaffAvailability::count());
        $this->assertSame(1, StaffWeekResponse::count());
    }

    // -------------------------------------------------- kilitliyken gezinme

    /**
     * Kilitliyken hafta degistirilemez.
     *
     * Degistirilebilseydi kisi baska bir haftayi kaydedip
     * "doldurdum" sanir, kilit ise acilmazdi.
     */
    public function test_kilitliyken_hafta_degistirilemez(): void
    {
        $this->remind();

        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->call('goToWeek', 1)
            ->assertSet('weekStart', self::TARGET)
            ->call('goToWeek', -1)
            ->assertSet('weekStart', self::TARGET);
    }

    public function test_kilit_yokken_hafta_degistirilebilir(): void
    {
        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->call('goToWeek', 1)
            ->assertSet('weekStart', '2027-01-18');
    }

    public function test_kilitliyken_ekran_sebebi_yaziyor(): void
    {
        $this->remind();

        Livewire::actingAs($this->staff())
            ->test(AvailabilityIndex::class)
            ->assertSee('Önce gelecek haftanın boş saatlerini bildir')
            ->assertSee('Bu hafta hiç müsait değilim');
    }
}
