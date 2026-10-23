<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\GoogleLoginService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);
    }

    /** Google'dan donen kullaniciyi taklit eder. */
    private function fakeGoogleUser(
        string $email = 'ogrenci@gmail.com',
        string $id = 'google-123',
        ?string $name = 'Mehmet Yılmaz',
    ): void {
        $googleUser = Mockery::mock(SocialiteUser::class);
        $googleUser->shouldReceive('getId')->andReturn($id);
        $googleUser->shouldReceive('getEmail')->andReturn($email);
        $googleUser->shouldReceive('getName')->andReturn($name);
        $googleUser->shouldReceive('getAvatar')->andReturn('https://lh3.googleusercontent.com/a/test');

        Socialite::shouldReceive('driver->user')->andReturn($googleUser);
    }

    public function test_ayarlanmamissa_buton_gorunmez(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->assertFalse(GoogleLoginService::isConfigured());

        $this->get('/login')->assertOk()->assertDontSee('Google ile devam et');
    }

    public function test_ayarliysa_buton_gorunur(): void
    {
        $this->get('/login')->assertOk()->assertSee('Google ile devam et');
    }

    public function test_ayarlanmamissa_yonlendirme_girise_doner(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get('/auth/google')->assertRedirect(route('login'));
    }

    // --------------------------------------------------- hesap acilisi

    public function test_google_ile_yeni_hesap_olusur(): void
    {
        $this->fakeGoogleUser();

        $this->get('/auth/google/callback')->assertRedirect(route('dashboard'));

        $user = User::where('email', 'ogrenci@gmail.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertTrue($user->hasVerifiedEmail(), 'Google adresi dogrulanmis sayilmali');
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.google_registered']);
    }

    public function test_google_ile_gelen_de_profil_kapisina_takilir(): void
    {
        $this->fakeGoogleUser();
        $this->get('/auth/google/callback');

        // Ogrenci numarasi/fakulte girmeden randevu alamaz
        $this->get('/randevu')->assertRedirect(route('profile.complete'));
    }

    // -------------------------------------------------- hesap eslesme

    /**
     * Ayni kisi once sifreyle kayit olduysa, Google ile girdiginde IKINCI
     * bir hesap acilmamali; aksi halde ayni kisi gunluk kotayi iki kez
     * kullanirdi.
     */
    public function test_ayni_epostali_mevcut_hesaba_baglanir(): void
    {
        $mevcut = User::factory()->create([
            'email' => 'ogrenci@gmail.com',
            'google_id' => null,
        ]);

        $this->fakeGoogleUser(email: 'ogrenci@gmail.com');

        $this->get('/auth/google/callback');

        $this->assertSame(1, User::count(), 'Ikinci bir hesap acilmis');
        $this->assertSame('google-123', $mevcut->refresh()->google_id);
        $this->assertAuthenticatedAs($mevcut);

        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.google_linked']);
    }

    public function test_ikinci_giriste_yeni_kayit_olusmaz(): void
    {
        $this->fakeGoogleUser();
        $this->get('/auth/google/callback');
        $this->post('/logout');

        $this->fakeGoogleUser();
        $this->get('/auth/google/callback');

        $this->assertSame(1, User::count());
    }

    public function test_profil_bilgileri_korunur(): void
    {
        $mevcut = User::factory()->create([
            'email' => 'ogrenci@gmail.com',
            'name' => 'Kendi Yazdigi Ad',
            'student_no' => '200101001',
        ]);

        $this->fakeGoogleUser(email: 'ogrenci@gmail.com', name: 'Google Adi');

        $this->get('/auth/google/callback');

        $mevcut->refresh();

        // Google adi mevcut adin uzerine YAZMAMALI
        $this->assertSame('Kendi Yazdigi Ad', $mevcut->name);
        $this->assertSame('200101001', $mevcut->student_no);
    }

    // ------------------------------------------------------- guvenlik

    /**
     * Askiya alinmis hesap Google kapisindan da giremez. Bu kontrol
     * olmasaydi sifre girisi kapatilan biri Google ile dolanirdi.
     */
    public function test_askiya_alinmis_hesap_google_ile_de_giremez(): void
    {
        User::factory()->create([
            'email' => 'ogrenci@gmail.com',
            'is_active' => false,
        ]);

        $this->fakeGoogleUser(email: 'ogrenci@gmail.com');

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_epostasiz_google_hesabi_reddedilir(): void
    {
        $this->fakeGoogleUser(email: '');

        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::count());
        $this->assertGuest();
    }

    public function test_google_hatasi_teknik_detay_sizdirmaz(): void
    {
        Socialite::shouldReceive('driver->user')
            ->andThrow(new \RuntimeException('invalid_grant: code expired'));

        // Kullaniciya gosterilen mesaj birebir bizim yazdigimiz olmali;
        // "invalid_grant: code expired" gibi bir teknik metin sizmamali.
        $this->get('/auth/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'email' => 'Google ile giriş tamamlanamadı. Lütfen tekrar dene.',
            ]);
    }
}
