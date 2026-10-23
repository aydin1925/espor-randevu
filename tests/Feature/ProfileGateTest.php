<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Profile\Complete;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileGateTest extends TestCase
{
    use RefreshDatabase;

    private function incompleteStudent(): User
    {
        return User::factory()->create([
            'role' => UserRole::Student,
            'student_no' => null,
            'faculty' => null,
            'department' => null,
            'phone' => null,
        ]);
    }

    private function completeStudent(): User
    {
        return User::factory()->create([
            'role' => UserRole::Student,
            'student_no' => '200101001',
            'faculty' => 'Mühendislik Fakültesi',
            'department' => 'Bilgisayar Mühendisliği',
            'phone' => '05551112233',
        ]);
    }

    // ------------------------------------------------------------ kapi

    public function test_profili_eksik_ogrenci_randevu_alamaz(): void
    {
        $this->actingAs($this->incompleteStudent())
            ->get('/randevu')
            ->assertRedirect(route('profile.complete'));
    }

    public function test_profili_eksik_ogrenci_randevularim_sayfasini_goremez(): void
    {
        $this->actingAs($this->incompleteStudent())
            ->get('/randevularim')
            ->assertRedirect(route('profile.complete'));
    }

    /** Kapi profil sayfasinin kendisini kapatmamali, yoksa sonsuz dongu olur. */
    public function test_profil_sayfasi_kapinin_disinda(): void
    {
        $this->actingAs($this->incompleteStudent())
            ->get('/profil-tamamla')
            ->assertOk()
            ->assertSee('Profilini tamamla');
    }

    public function test_profili_tam_ogrenci_randevu_alabilir(): void
    {
        $this->actingAs($this->completeStudent())
            ->get('/randevu')
            ->assertOk();
    }

    /** Yoneticiden ogrenci numarasi istemek anlamsiz; muaflar. */
    public function test_yonetici_profil_kapisina_takilmaz(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'student_no' => null,
            'faculty' => null,
        ]);

        $this->assertTrue($admin->hasCompleteProfile());

        $this->actingAs($admin)->get('/randevu')->assertOk();
    }

    // ----------------------------------------------------------- form

    public function test_profil_kaydedilince_kapi_acilir(): void
    {
        $student = $this->incompleteStudent();

        Livewire::actingAs($student)
            ->test(Complete::class)
            ->set('name', 'Mehmet Yılmaz')
            ->set('studentNo', '200101055')
            ->set('faculty', 'Mühendislik Fakültesi')
            ->set('department', 'Bilgisayar Mühendisliği')
            ->set('phone', '05551112233')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Artık randevu alabilirsin');

        $student->refresh();

        $this->assertTrue($student->hasCompleteProfile());
        $this->assertSame('Mühendislik Fakültesi', $student->faculty);

        $this->actingAs($student)->get('/randevu')->assertOk();
    }

    public function test_eksik_alanlar_dogrulamada_takilir(): void
    {
        Livewire::actingAs($this->incompleteStudent())
            ->test(Complete::class)
            ->set('name', '')
            ->call('save')
            ->assertHasErrors(['name', 'studentNo', 'faculty', 'department', 'phone']);
    }

    /**
     * Acilir liste tarayicida degistirilebilir; sunucu listede olmayan
     * bir fakulteyi kabul etmemeli.
     */
    public function test_listede_olmayan_fakulte_reddedilir(): void
    {
        Livewire::actingAs($this->incompleteStudent())
            ->test(Complete::class)
            ->set('name', 'Mehmet Yılmaz')
            ->set('studentNo', '200101055')
            ->set('faculty', 'Hogwarts Cadılık Fakültesi')
            ->set('department', 'Simya')
            ->set('phone', '05551112233')
            ->call('save')
            ->assertHasErrors('faculty');
    }

    public function test_meslek_yuksekokulu_da_secilebilir(): void
    {
        $student = $this->incompleteStudent();

        Livewire::actingAs($student)
            ->test(Complete::class)
            ->set('name', 'Ayşe Kaya')
            ->set('studentNo', '200101066')
            ->set('faculty', 'Şanlıurfa Teknik Bilimler Meslek Yüksekokulu')
            ->set('department', 'Bilgisayar Programcılığı')
            ->set('phone', '05551112244')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($student->refresh()->hasCompleteProfile());
    }

    public function test_fakulte_listesi_uc_gruptan_olusuyor(): void
    {
        $groups = config('espor.faculties');

        $this->assertArrayHasKey('Fakülteler', $groups);
        $this->assertArrayHasKey('Yüksekokullar', $groups);
        $this->assertArrayHasKey('Meslek Yüksekokulları', $groups);
        $this->assertCount(14, $groups['Fakülteler']);
    }
}
