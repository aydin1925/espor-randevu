<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Livewire\Reservations\Index as MyReservations;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class MyReservationsTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        // Bu sinif listeleme ve iptal kurallarini sinar, bildirimleri degil.
        Queue::fake();

        $this->service = app(ReservationService::class);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
    }

    private function reservationFor(User $user, int $daysAhead = 1): Reservation
    {
        $start = CarbonImmutable::parse('today')->addDays($daysAhead)->setTime(20, 0);

        return $this->service->create($user, [
            'starts_at' => $start,
            'ends_at' => $start->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    public function test_ogrenci_kendi_randevularini_gorur(): void
    {
        $reservation = $this->reservationFor($this->student);

        $this->actingAs($this->student)
            ->get('/randevularim')
            ->assertOk()
            ->assertSee('#'.$reservation->id)
            ->assertSee('Onay bekliyor');
    }

    public function test_baskasinin_randevusu_listede_gorunmez(): void
    {
        $digerOgrenci = User::factory()->create(['role' => UserRole::Student]);
        $digerinKaydi = $this->reservationFor($digerOgrenci, 2);

        $this->actingAs($this->student)
            ->get('/randevularim')
            ->assertOk()
            ->assertDontSee('#'.$digerinKaydi->id);
    }

    /**
     * Guvenlik: ekranda gorunmeyen bir kaydin id'si elle gonderilirse
     * ne olur? Sorgudaki sahiplik filtresi kaydi hic bulamamali.
     */
    public function test_baskasinin_randevusu_id_gonderilerek_iptal_edilemez(): void
    {
        $digerOgrenci = User::factory()->create(['role' => UserRole::Student]);
        $digerinKaydi = $this->reservationFor($digerOgrenci, 2);

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('cancel', $digerinKaydi->id)
            ->assertStatus(404);

        // Asil kanit: baskasinin randevusu el degmemis kalmali
        $this->assertSame(ReservationStatus::Pending, $digerinKaydi->refresh()->status);
        $this->assertSame(2, $digerinKaydi->slots()->count());
    }

    public function test_ogrenci_randevusunu_iptal_eder(): void
    {
        $reservation = $this->reservationFor($this->student);

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('cancel', $reservation->id)
            ->assertSee('iptal edildi');

        $reservation->refresh();

        $this->assertSame(ReservationStatus::Cancelled, $reservation->status);
        $this->assertSame(0, $reservation->slots()->count());
    }

    public function test_sure_gectiyse_403_degil_aciklayici_mesaj_gosterilir(): void
    {
        Setting::put('cancellation_deadline_hours', 2);

        $reservation = $this->reservationFor($this->student);

        // Randevuyu 1 saat sonraya cek
        $reservation->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(3),
        ]);

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('cancel', $reservation->id)
            ->assertSee('2 saatten az kaldığı için');

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }

    public function test_iptal_edilemeyen_randevuda_dugme_gosterilmez(): void
    {
        Setting::put('cancellation_deadline_hours', 2);

        $reservation = $this->reservationFor($this->student);
        $reservation->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(3),
        ]);

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->assertDontSee('İptal et');
    }

    public function test_filtre_gecmis_randevulari_ayirir(): void
    {
        $gelecek = $this->reservationFor($this->student);

        $gecmis = $this->reservationFor($this->student, 3);
        $gecmis->update([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHours(2),
        ]);

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->assertSee('#'.$gelecek->id)
            ->assertDontSee('#'.$gecmis->id)
            ->set('filter', 'past')
            ->assertSee('#'.$gecmis->id)
            ->assertDontSee('#'.$gelecek->id);
    }

    public function test_hic_randevu_yoksa_yonlendirme_gosterilir(): void
    {
        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->assertSee('Burada henüz bir randevu yok');
    }
}
