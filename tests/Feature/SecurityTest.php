<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('');
    }

    /** @param  array<string, mixed>  $overrides */
    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Deneme Kullanici',
            'email' => 'deneme@ornek.com',
            'password' => 'Cok-Guclu-Sifre-123',
            'password_confirmation' => 'Cok-Guclu-Sifre-123',
            'kvkk' => '1',
        ], $overrides);
    }

    // ------------------------------------------------------ hiz siniri

    /**
     * Kayit sinirinin anahtari YALNIZCA IP. Her denemede farkli e-posta
     * kullanmak siniri atlatmamali - toplu hesap acmaya karsi korunuyoruz.
     */
    public function test_kayit_ucu_farkli_epostalarla_da_sinira_takilir(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $this->registerPayload([
                'email' => "deneme{$i}@ornek.com",
                'kvkk' => null,   // dogrulamada taksin, hesap acilmasin
            ]));
        }

        $this->post('/register', $this->registerPayload(['email' => 'bambaska@ornek.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::count(), 'Sinira takilan istek hesap acmamali');
    }

    public function test_sifre_sifirlama_ucu_hiz_sinirina_takilir(): void
    {
        $user = User::factory()->create(['email' => 'kurban@ornek.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => $user->email]);
        }

        // 6. istek engellenmeli: mail bombasi onleniyor
        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email');
    }

    public function test_giris_ucunun_siniri_zaten_tanimli(): void
    {
        $this->assertNotNull(RateLimiter::limiter('login'), 'Fortify login limiter tanimli olmali');
    }

    /** Cikis gibi zararsiz uclar sinirlanmamali. */
    public function test_zararsiz_uclar_sinirlanmaz(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post('/logout')->assertRedirect();
        }

        $this->assertGuest();
    }

    // ------------------------------------------------- bosta kalma

    public function test_panelde_bosta_kalinca_oturum_kapanir(): void
    {
        config(['espor.admin_idle_timeout_minutes' => 30]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/panel/randevular')->assertOk();

        $this->travel(31)->minutes();

        $this->get('/panel/randevular')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_islem_yapildikca_oturum_kapanmaz(): void
    {
        config(['espor.admin_idle_timeout_minutes' => 30]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/panel/randevular')->assertOk();

        // 20 dakikada bir islem yapiliyor: toplam 60 dakika gecse de kapanmamali
        for ($i = 0; $i < 3; $i++) {
            $this->travel(20)->minutes();
            $this->get('/panel/randevular')->assertOk();
        }

        $this->assertAuthenticatedAs($admin);
    }

    /** Ogrenci tarafi zaman asimindan etkilenmemeli. */
    public function test_ogrenci_sayfalari_zaman_asimina_ugramaz(): void
    {
        config(['espor.admin_idle_timeout_minutes' => 30]);

        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/randevu')->assertOk();

        $this->travel(90)->minutes();

        $this->get('/randevu')->assertOk();
        $this->assertAuthenticatedAs($student);
    }

    public function test_zaman_asimi_sifirlanirsa_kontrol_devre_disi(): void
    {
        config(['espor.admin_idle_timeout_minutes' => 0]);

        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/panel/randevular')->assertOk();

        $this->travel(5)->hours();

        $this->get('/panel/randevular')->assertOk();
    }

    // ------------------------------------------------ guvenlik basliklari

    public function test_guvenlik_basliklari_gonderiliyor(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
    }

    // ------------------------------------------------------ oturum ayari

    public function test_oturum_cerezi_guvenli_ayarlanmis(): void
    {
        $this->assertTrue(config('session.http_only'), 'JavaScript cerezi okuyabilmemeli');
        $this->assertSame('lax', config('session.same_site'), 'Google donusu icin lax gerekli, strict kirar');
        $this->assertTrue(config('session.encrypt'), 'Oturum icerigi sifrelenmeli');
    }
}
