<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Settings\Index as SettingsScreen;
use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Sistem ayarlari ekrani.
 *
 * Bu degerler bastan beri settings tablosundaydi ama hicbir ekrandan
 * degistirilemiyordu: kotayi degistirmek icin veritabanina girmek
 * gerekiyordu. Ekran bunu kapatiyor, testler de ekranin yanlis bir
 * degeri kabul etmedigini sabitliyor - cunku buradaki tek bir sayi
 * butun randevu akisini durdurabilir.
 */
class SystemSettingsScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $superadmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);

        $this->superadmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
    }

    private function screen(): Testable
    {
        return Livewire::actingAs($this->superadmin)->test(SettingsScreen::class);
    }

    // ------------------------------------------------------------- ekran

    public function test_ekran_ayarlari_etiketleriyle_gosterir(): void
    {
        $this->screen()
            ->assertSee('Öğrenci başına günlük en fazla saat')
            ->assertSee('En uzun randevu süresi (saat)')
            ->assertSee('İletişim e-postası');
    }

    /**
     * Ana salter bu ekranda DUZENLENEMEZ.
     *
     * Ayni tabloda duruyor ama yetkisi farkli: salteri moderator de
     * cevirebiliyor, bu ekrana ise yalnizca super admin girebiliyor.
     * Ayni tabloda olmak ayni ekranda olmak icin sebep degil.
     */
    public function test_ana_salter_bu_ekranda_duzenlenemez(): void
    {
        $this->screen()->assertDontSee('Merkez randevuya açık');
    }

    // ----------------------------------------------------------- kaydetme

    public function test_deger_kaydedilir(): void
    {
        $this->screen()
            ->set('values.daily_quota_hours', '6')
            ->set('values.contact_phone', '0414 318 30 00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(6, Setting::get('daily_quota_hours'));
        $this->assertSame('0414 318 30 00', Setting::get('contact_phone'));
    }

    public function test_degisiklik_yoksa_kayit_yazilmaz(): void
    {
        $this->screen()
            ->call('save')
            ->assertSee('Değişiklik yok');

        $this->assertSame(0, ActivityLog::where('action', 'settings.updated')->count());
    }

    /** Loga yalnizca degisen anahtar yazilir, formun tamami degil. */
    public function test_isleme_yalnizca_degisenler_yazilir(): void
    {
        $this->screen()
            ->set('values.daily_quota_hours', '8')
            ->call('save');

        $log = ActivityLog::where('action', 'settings.updated')->sole();
        $changed = $log->meta['changed'];

        $this->assertSame(['daily_quota_hours'], array_keys($changed));
        $this->assertSame('24', $changed['daily_quota_hours']['from']);
        $this->assertSame('8', $changed['daily_quota_hours']['to']);
        $this->assertSame($this->superadmin->id, $log->user_id);
    }

    // --------------------------------------------------------- dogrulama

    /**
     * En kisa sure en uzundan buyuk olamaz.
     *
     * Tek tek bakildiginda ikisi de gecerli; birlikte anlamsiz. Boyle
     * kaydedilse randevu ekrani hicbir araligi kabul etmez hale gelir
     * ve hata vermedigi icin sebebi gorunmezdi.
     */
    public function test_en_kisa_sure_en_uzundan_buyuk_olamaz(): void
    {
        $this->screen()
            ->set('values.min_reservation_hours', '6')
            ->set('values.max_reservation_hours', '2')
            ->call('save')
            ->assertHasErrors('values.min_reservation_hours');

        $this->assertSame(1, Setting::get('min_reservation_hours'));
        $this->assertSame(6, Setting::get('max_reservation_hours'));
    }

    public function test_gecersiz_eposta_kabul_edilmez(): void
    {
        $this->screen()
            ->set('values.contact_email', 'bu bir eposta degil')
            ->call('save')
            ->assertHasErrors('values.contact_email');

        $this->assertSame('', Setting::get('contact_email'));
    }

    public function test_sinir_disi_sayi_kabul_edilmez(): void
    {
        $this->screen()
            ->set('values.daily_quota_hours', '0')
            ->call('save')
            ->assertHasErrors('values.daily_quota_hours');

        $this->screen()
            ->set('values.daily_quota_hours', '99')
            ->call('save')
            ->assertHasErrors('values.daily_quota_hours');

        $this->assertSame(24, Setting::get('daily_quota_hours'));
    }

    /** Iletisim alanlari bos BIRAKILABILIR; zorunlu degil. */
    public function test_iletisim_alanlari_bos_birakilabilir(): void
    {
        $this->screen()
            ->set('values.contact_email', '')
            ->set('values.contact_address', '')
            ->call('save')
            ->assertHasNoErrors();
    }

    // ------------------------------------------------------------ footer

    public function test_iletisim_bilgisi_aydinlatma_metninde_gorunur(): void
    {
        Setting::put('contact_email', 'espor@harran.edu.tr');
        Setting::put('contact_instagram', '@hruespor');

        $this->get('/kvkk')
            ->assertOk()
            ->assertSee('espor@harran.edu.tr')
            ->assertSee('instagram.com/hruespor', escape: false);
    }

    /**
     * Doldurulmamis iletisim bilgisi footer'i HIC cizmiyor.
     *
     * Bos bir "Telefon: —" satiri bilgi vermiyor; dahasi, henuz
     * doldurulmamis bir alani ziyaretciye gostermek sistemi yarim
     * gosteriyor.
     */
    public function test_bos_iletisim_bilgisi_footer_cizmez(): void
    {
        $this->get('/kvkk')
            ->assertOk()
            ->assertDontSee('mailto:', escape: false)
            ->assertDontSee('instagram.com', escape: false);
    }

    // ------------------------------------------------------------- model

    /**
     * Setting::put, tabloda olmayan anahtari OLUSTURUR.
     *
     * Eskiden where()->update() kullaniyordu: satir yoksa sifir satir
     * guncelliyor ve hata vermiyordu. Yeni bir ayar ekleyip canlida
     * seeder'i calistirmayi unutmak, "kaydedildi" diyen ama hicbir sey
     * kaydetmeyen bir ekran demekti.
     */
    public function test_olmayan_anahtar_yazilirken_olusturulur(): void
    {
        $this->assertNull(Setting::get('yeni_ayar'));

        Setting::put('yeni_ayar', 42);

        $this->assertSame(42, Setting::get('yeni_ayar'));
        $this->assertDatabaseHas('settings', ['key' => 'yeni_ayar', 'type' => 'int']);
    }

    /**
     * Seeder var olan bir ayarin DEGERINI ezmez.
     *
     * Deploy sirasinda db:seed calistirmak, yoneticinin panelden
     * kapattigi merkezi sessizce geri acardi.
     */
    public function test_seeder_mevcut_degeri_ezmez(): void
    {
        Setting::put('reservations_open', false);
        Setting::put('daily_quota_hours', 3);

        $this->seed(SettingSeeder::class);

        $this->assertFalse((bool) Setting::get('reservations_open'));
        $this->assertSame(3, Setting::get('daily_quota_hours'));
    }
}
