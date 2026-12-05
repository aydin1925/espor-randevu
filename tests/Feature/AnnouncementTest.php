<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Announcements\Index;
use App\Models\Announcement;
use App\Models\User;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function announcement(array $overrides = []): Announcement
    {
        return Announcement::create(array_merge([
            'title' => 'Merkez yarın kapalı',
            'body' => 'Bakım çalışması nedeniyle merkez kapalı olacaktır.',
            'is_active' => true,
            'created_by' => $this->admin->id,
        ], $overrides));
    }

    // ------------------------------------------------- yayin araligi

    public function test_yayindaki_duyuru_gorunur(): void
    {
        $this->announcement();

        $this->assertSame(1, Announcement::active()->count());
    }

    public function test_yayindan_kaldirilan_duyuru_gorunmez(): void
    {
        $this->announcement(['is_active' => false]);

        $this->assertSame(0, Announcement::active()->count());
    }

    public function test_yayina_girmemis_duyuru_gorunmez(): void
    {
        $this->announcement(['starts_at' => now()->addDay()]);

        $this->assertSame(0, Announcement::active()->count());
    }

    public function test_suresi_dolan_duyuru_gorunmez(): void
    {
        $this->announcement(['ends_at' => now()->subHour()]);

        $this->assertSame(0, Announcement::active()->count());
    }

    public function test_tarihsiz_duyuru_surekli_yayinda(): void
    {
        $this->announcement(['starts_at' => null, 'ends_at' => null]);

        $this->assertSame(1, Announcement::active()->count());
    }

    // ------------------------------------------------------ gorunurluk

    public function test_duyuru_ana_sayfada_gorunur(): void
    {
        $this->announcement();

        $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Merkez yarın kapalı');
    }

    /** Duyurunun en cok ise yaradigi an randevu alirken. */
    public function test_duyuru_randevu_ekraninda_da_gorunur(): void
    {
        $this->announcement();

        $this->actingAs($this->student)
            ->get('/randevu')
            ->assertOk()
            ->assertSee('Merkez yarın kapalı');
    }

    public function test_yayindan_kaldirilan_duyuru_hicbir_ekranda_gorunmez(): void
    {
        $this->announcement(['is_active' => false]);

        $this->actingAs($this->student)->get('/dashboard')->assertDontSee('Merkez yarın kapalı');
        $this->actingAs($this->student)->get('/randevu')->assertDontSee('Merkez yarın kapalı');
    }

    // ----------------------------------------------------------- panel

    public function test_ogrenci_duyuru_paneline_giremez(): void
    {
        $this->actingAs($this->student)->get('/panel/duyurular')->assertForbidden();
    }

    public function test_yonetici_duyuru_ekler(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('create')
            ->set('title', 'Turnuva var')
            ->set('body', 'Cumartesi günü turnuva düzenlenecek.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Duyuru eklendi');

        $this->assertDatabaseHas('announcements', [
            'title' => 'Turnuva var',
            'created_by' => $this->admin->id,
        ]);

        $this->assertDatabaseHas('activity_logs', ['action' => 'announcement.created']);
    }

    public function test_baslik_ve_metin_zorunlu(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('create')
            ->set('title', '')
            ->set('body', '')
            ->call('save')
            ->assertHasErrors(['title', 'body']);

        $this->assertSame(0, Announcement::count());
    }

    public function test_bitis_baslangictan_once_olamaz(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('create')
            ->set('title', 'Deneme')
            ->set('body', 'Deneme metni')
            ->set('startsAt', now()->addDays(2)->format('Y-m-d\TH:i'))
            ->set('endsAt', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasErrors('endsAt');
    }

    /** Yayindan kaldirmak SILMEZ: gecmis duyuru kaydi kalsin. */
    public function test_yayindan_kaldirmak_kaydi_silmez(): void
    {
        $announcement = $this->announcement();

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('toggle', $announcement->id)
            ->assertSee('yayından kaldırıldı');

        $this->assertSame(1, Announcement::count());
        $this->assertFalse($announcement->refresh()->is_active);
    }

    // ------------------------------------------------------ ana sayfa

    public function test_yonetici_ana_sayfada_bekleyen_sayisini_gorur(): void
    {
        $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Onay bekleyen');
    }

    /**
     * Randevusu olmayan ogrenci bos bir ekranla karsilasmamali; ana sayfa
     * onu randevu almaya yonlendirmeli. Asagidaki metin o yonlendirmenin
     * tasiyicisi: metin degisirse bu test de bilerek degisir.
     */
    public function test_ogrenci_ana_sayfada_randevu_yonlendirmesi_gorur(): void
    {
        $this->actingAs($this->student)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Merkez 24 saat açık')
            ->assertSee('Randevu al');
    }

    public function test_profili_eksik_ogrenci_ana_sayfada_uyarilir(): void
    {
        $eksik = User::factory()->create([
            'role' => UserRole::Student,
            'student_no' => null,
            'faculty' => null,
        ]);

        $this->actingAs($eksik)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Önce profilini tamamla')
            ->assertSee(route('profile.complete'));
    }
}
