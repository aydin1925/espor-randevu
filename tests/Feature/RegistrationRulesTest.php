<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\KvkkConsent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationRulesTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aydin Sahin',
            'email' => 'aydin.sahin@harran.edu.tr',
            'password' => 'Cok-Guclu-Sifre-123',
            'password_confirmation' => 'Cok-Guclu-Sifre-123',
            'kvkk' => '1',
        ], $overrides);
    }

    public function test_kayit_olunabilir(): void
    {
        $this->post('/register', $this->payload())
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'aydin.sahin@harran.edu.tr')->first();

        $this->assertNotNull($user);
        $this->assertSame(UserRole::Student, $user->role);
    }

    /**
     * Ogrenci numarasi, fakulte, bolum ve telefon kayitta SORULMAZ.
     * Onlar profil ekraninda toplaniyor; Google ile giren kullanici bu
     * formdan hic gecmedigi icin tek kapi orasi.
     */
    public function test_ogrenci_bilgileri_kayitta_istenmez(): void
    {
        $this->post('/register', $this->payload())
            ->assertSessionHasNoErrors();

        $user = User::first();

        $this->assertNull($user->student_no);
        $this->assertNull($user->faculty);
        $this->assertFalse($user->hasCompleteProfile());
    }

    public function test_kvkk_onayi_olmadan_kayit_olunamaz(): void
    {
        $this->post('/register', $this->payload(['kvkk' => null]))
            ->assertSessionHasErrors('kvkk');

        $this->assertSame(0, User::count());
    }

    public function test_riza_kaydi_surumuyle_birlikte_tutulur(): void
    {
        $this->post('/register', $this->payload());

        $user = User::first();
        $consent = KvkkConsent::where('user_id', $user->id)->first();

        $this->assertNotNull($consent);
        $this->assertSame((string) config('espor.kvkk_version'), $consent->version);
        $this->assertNotNull($consent->consented_at);
    }

    public function test_buyuk_harfli_eposta_kucultulur(): void
    {
        $this->post('/register', $this->payload(['email' => 'Aydin.Sahin@Harran.Edu.Tr']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'aydin.sahin@harran.edu.tr')->count());
    }

    // ------------------------------------------------ alan adi kisiti

    /**
     * Kisit su anda KAPALI (.env'de ALLOWED_EMAIL_DOMAINS bos).
     * Asagidaki testler kisidi .env'den degil config'den kurar: testler
     * ortam dosyasina bagli olmamali, yoksa baska bir makinede baska
     * sonuc verir.
     */
    public function test_kisit_kapaliyken_her_alan_adi_kabul_edilir(): void
    {
        config(['espor.allowed_email_domains' => []]);

        $this->post('/register', $this->payload(['email' => 'biri@gmail.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'biri@gmail.com')->count());
    }

    public function test_kisit_acikken_disaridan_eposta_reddedilir(): void
    {
        config(['espor.allowed_email_domains' => ['harran.edu.tr']]);

        $this->post('/register', $this->payload(['email' => 'biri@gmail.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
    }

    public function test_kisit_acikken_benzer_gorunen_alan_adi_reddedilir(): void
    {
        config(['espor.allowed_email_domains' => ['harran.edu.tr']]);

        // harran.edu.tr.sahte.com gecmemeli
        $this->post('/register', $this->payload(['email' => 'biri@harran.edu.tr.sahte.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_kisit_acikken_superadmin_adresi_muaf(): void
    {
        config([
            'espor.allowed_email_domains' => ['harran.edu.tr'],
            'app.superadmin_email' => 'kurucu@gmail.com',
        ]);

        $this->post('/register', $this->payload(['email' => 'kurucu@gmail.com']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'kurucu@gmail.com')->count());
    }

    public function test_kvkk_sayfasi_herkese_acik(): void
    {
        $this->get('/kvkk')
            ->assertOk()
            ->assertSee('Aydınlatma');
    }
}
