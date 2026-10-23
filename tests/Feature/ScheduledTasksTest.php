<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\ReservationSlot;
use App\Models\User;
use App\Notifications\ReservationExpired;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScheduledTasksTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private User $student;

    private User $admin;

    private CarbonImmutable $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        Queue::fake();

        $this->service = app(ReservationService::class);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->tomorrow = CarbonImmutable::parse('tomorrow')->setTime(20, 0);
    }

    private function reservation(): Reservation
    {
        return $this->service->create($this->student, [
            'starts_at' => $this->tomorrow,
            'ends_at' => $this->tomorrow->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    // ------------------------------------------------- suresi dolanlar

    public function test_suresi_dolan_talep_duser_ve_slotlari_serbest_kalir(): void
    {
        Notification::fake();

        $reservation = $this->reservation();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $this->artisan('reservations:expire-pending')
            ->expectsOutputToContain('1 talep dusuruldu')
            ->assertSuccessful();

        $reservation->refresh();

        $this->assertSame(ReservationStatus::Expired, $reservation->status);
        $this->assertSame(0, $reservation->slots()->count());

        Notification::assertSentTo($this->student, ReservationExpired::class);
    }

    public function test_suresi_dolmamis_talebe_dokunulmaz(): void
    {
        $reservation = $this->reservation();
        $reservation->update(['expires_at' => now()->addHours(5)]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
        $this->assertSame(2, $reservation->slots()->count());
    }

    public function test_onaylanmis_randevu_suresi_dolmaz(): void
    {
        $reservation = $this->reservation();
        $this->service->approve($reservation, $this->admin);

        // Onayda expires_at temizleniyor; yine de gecmise cekip deneyelim
        $reservation->update(['expires_at' => now()->subDay()]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        $this->assertSame(ReservationStatus::Approved, $reservation->refresh()->status);
    }

    public function test_dusen_talebin_saatleri_yeniden_alinabilir(): void
    {
        // Butun bilgisayarlari doldur
        $reservations = [];

        for ($i = 0; $i < 10; $i++) {
            $reservations[] = $this->reservation();
        }

        $this->assertSame(10, ReservationSlot::query()->distinct()->count('device_id'));

        // Birinin suresini doldur
        $reservations[0]->update(['expires_at' => now()->subMinute()]);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        // Artik yeni bir talep gecmeli
        $yeni = $this->reservation();

        $this->assertSame(ReservationStatus::Pending, $yeni->status);
    }

    // ---------------------------------------------------- tamamlananlar

    public function test_saati_gecmis_onayli_randevu_tamamlanir(): void
    {
        $reservation = $this->reservation();
        $this->service->approve($reservation, $this->admin);

        $reservation->update([
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
        ]);

        $this->artisan('reservations:complete-finished')
            ->expectsOutputToContain('1 randevu')
            ->assertSuccessful();

        $this->assertSame(ReservationStatus::Completed, $reservation->refresh()->status);
    }

    public function test_tamamlanan_randevunun_slotlari_silinmez(): void
    {
        $reservation = $this->reservation();
        $this->service->approve($reservation, $this->admin);
        $reservation->update(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);

        $this->artisan('reservations:complete-finished')->assertSuccessful();

        // Gecmis doluluk raporlarin kaynagi; silinmemeli
        $this->assertSame(2, $reservation->refresh()->slots()->count());
    }

    public function test_devam_eden_randevu_tamamlanmaz(): void
    {
        $reservation = $this->reservation();
        $this->service->approve($reservation, $this->admin);

        $reservation->update([
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),   // hala suruyor
        ]);

        $this->artisan('reservations:complete-finished')->assertSuccessful();

        $this->assertSame(ReservationStatus::Approved, $reservation->refresh()->status);
    }

    public function test_onaylanmamis_randevu_tamamlanmaz(): void
    {
        $reservation = $this->reservation();   // pending

        $reservation->update([
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
        ]);

        $this->artisan('reservations:complete-finished')->assertSuccessful();

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }

    public function test_dusen_talep_musaitlik_izgarasinda_bos_gorunur(): void
    {
        $reservation = $this->reservation();
        $reservation->update(['expires_at' => now()->subMinute()]);

        $availability = app(AvailabilityService::class);
        $once = $availability->hourlyAvailability($this->tomorrow->toDateString(), DeviceType::Pc);

        $this->assertSame(1, $once[20]['busy']);

        $this->artisan('reservations:expire-pending')->assertSuccessful();

        // Servis ici onbellek yuzunden yeni ornek al
        $sonra = app(AvailabilityService::class)
            ->hourlyAvailability($this->tomorrow->toDateString(), DeviceType::Pc);

        $this->assertSame(0, $sonra[20]['busy']);
    }
}
