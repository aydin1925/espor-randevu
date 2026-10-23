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
            'student_no' => '200101001',
            'department' => 'Bilgisayar Mühendisliği',
            'phone' => '05551112233',
            'password' => 'Cok-Guclu-Sifre-123',
            'password_confirmation' => 'Cok-Guclu-Sifre-123',
            'kvkk' => '1',
        ], $overrides);
    }

    public function test_universite_epostasiyla_kayit_olunur(): void
    {
        $this->post('/register', $this->payload())
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'aydin.sahin@harran.edu.tr')->first();

        $this->assertNotNull($user);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertSame('200101001', $user->student_no);
        $this->assertSame('Bilgisayar Mühendisliği', $user->department);
    }

    public function test_disaridan_eposta_reddedilir(): void
    {
        $this->post('/register', $this->payload(['email' => 'biri@gmail.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::where('email', 'biri@gmail.com')->count());
    }

    public function test_benzer_gorunen_alan_adi_reddedilir(): void
    {
        // harran.edu.tr.sahte.com gibi bir adres gecmemeli
        $this->post('/register', $this->payload(['email' => 'biri@harran.edu.tr.sahte.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_buyuk_harfli_eposta_kabul_edilir_ve_kucultulur(): void
    {
        $this->post('/register', $this->payload(['email' => 'Aydin.Sahin@Harran.Edu.Tr']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::where('email', 'aydin.sahin@harran.edu.tr')->count());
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

    public function test_ogrenci_bilgileri_zorunlu(): void
    {
        $this->post('/register', $this->payload([
            'student_no' => '',
            'department' => '',
            'phone' => '',
        ]))->assertSessionHasErrors(['student_no', 'department', 'phone']);

        $this->assertSame(0, User::count());
    }

    public function test_superadmin_adresi_kisittan_muaf(): void
    {
        config(['app.superadmin_email' => 'kurucu@gmail.com']);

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
