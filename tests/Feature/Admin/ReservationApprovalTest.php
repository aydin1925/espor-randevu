<?php

namespace Tests\Feature\Admin;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Reservations\Index;
use App\Models\Reservation;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class ReservationApprovalTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        // Bu sinif onay ekranini sinar, bildirimleri degil.
        Queue::fake();

        $this->service = app(ReservationService::class);
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
    }

    private function pending(): Reservation
    {
        $start = CarbonImmutable::parse('tomorrow')->setTime(20, 0);

        return $this->service->create($this->student, [
            'starts_at' => $start,
            'ends_at' => $start->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    public function test_ogrenci_randevu_paneline_giremez(): void
    {
        $this->actingAs($this->student)
            ->get('/panel/randevular')
            ->assertForbidden();
    }

    public function test_yonetici_bekleyen_talepleri_gorur(): void
    {
        $this->pending();

        $this->actingAs($this->admin)
            ->get('/panel/randevular')
            ->assertOk()
            ->assertSee($this->student->name)
            ->assertSee('Onay bekliyor');
    }

    public function test_panel_kokunden_randevulara_yonlendirir(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel')
            ->assertRedirect('/panel/randevular');
    }

    public function test_yonetici_talebi_onaylar(): void
    {
        $reservation = $this->pending();

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('approve', $reservation->id)
            ->assertSee('onaylandı');

        $reservation->refresh();

        $this->assertSame(ReservationStatus::Approved, $reservation->status);
        $this->assertSame($this->admin->id, $reservation->decided_by);
        $this->assertSame(2, $reservation->slots()->count());
    }

    public function test_yonetici_gerekceyle_reddeder(): void
    {
        $reservation = $this->pending();

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('startReject', $reservation->id)
            ->set('rejectReason', 'O saatte turnuva var.')
            ->call('reject')
            ->assertSee('reddedildi');

        $reservation->refresh();

        $this->assertSame(ReservationStatus::Rejected, $reservation->status);
        $this->assertSame('O saatte turnuva var.', $reservation->reject_reason);
        $this->assertSame(0, $reservation->slots()->count());
    }

    public function test_gerekcesiz_ret_pencereyi_kapatmaz(): void
    {
        $reservation = $this->pending();

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->call('startReject', $reservation->id)
            ->set('rejectReason', '')
            ->call('reject')
            ->assertSet('rejectingId', $reservation->id)
            ->assertSee('gerekçesi');

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }

    public function test_ayni_talebi_ikinci_yonetici_karara_baglayamaz(): void
    {
        $reservation = $this->pending();
        $ikinciYonetici = User::factory()->create(['role' => UserRole::Admin]);

        // Birinci yonetici onaylar
        $this->service->approve($reservation, $this->admin);

        // Ikincisi ekraninda hala "bekliyor" goruyordu, onaylamaya calisir
        Livewire::actingAs($ikinciYonetici)
            ->test(Index::class)
            ->call('approve', $reservation->id)
            ->assertSee('zaten karara bağlanmış');

        // Ilk karar bozulmamali
        $this->assertSame($this->admin->id, $reservation->refresh()->decided_by);
    }

    public function test_filtre_tumunu_gosterir(): void
    {
        $reservation = $this->pending();
        $this->service->reject($reservation, $this->admin, 'Merkez kapali.');

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->assertDontSee('Merkez kapali.')
            ->set('filter', 'all')
            ->assertSee('Merkez kapali.');
    }
}
