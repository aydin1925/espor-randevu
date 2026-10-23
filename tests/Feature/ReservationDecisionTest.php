<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Exceptions\ReservationException;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ReservationDecisionTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private CarbonImmutable $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        // Bu sinif karar kurallarini sinar, bildirimleri degil.
        Queue::fake();

        $this->service = app(ReservationService::class);
        $this->tomorrow = CarbonImmutable::parse('tomorrow')->setTime(10, 0);
    }

    private function student(): User
    {
        return User::factory()->create(['role' => UserRole::Student]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    private function pendingReservation(?User $student = null): Reservation
    {
        return $this->service->create($student ?? $this->student(), [
            'starts_at' => $this->tomorrow,
            'ends_at' => $this->tomorrow->addHours(3),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    // ---------------------------------------------------------------- onay

    public function test_yonetici_talebi_onaylar(): void
    {
        $admin = $this->admin();
        $reservation = $this->pendingReservation();

        $approved = $this->service->approve($reservation, $admin);

        $this->assertSame(ReservationStatus::Approved, $approved->status);
        $this->assertSame($admin->id, $approved->decided_by);
        $this->assertNotNull($approved->decided_at);
        $this->assertNull($approved->expires_at, 'Onaylanan randevu otomatik dusmemeli');

        // Slotlar talep aninda yazilmisti, onayda dokunulmamali
        $this->assertSame(3, $approved->slots()->count());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reservation.approved',
            'user_id' => $admin->id,
        ]);
    }

    public function test_onaylanmis_talep_tekrar_karara_baglanamaz(): void
    {
        $admin = $this->admin();
        $reservation = $this->pendingReservation();

        $this->service->approve($reservation, $admin);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('zaten karara bağlanmış');

        $this->service->approve($reservation, $admin);
    }

    public function test_ogrenci_talep_onaylayamaz(): void
    {
        $reservation = $this->pendingReservation();

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('yetkin yok');

        $this->service->approve($reservation, $this->student());
    }

    // ----------------------------------------------------------------- ret

    public function test_yonetici_gerekceyle_reddeder(): void
    {
        $admin = $this->admin();
        $reservation = $this->pendingReservation();

        $rejected = $this->service->reject($reservation, $admin, 'Merkez o saatte etkinlik icin kapali.');

        $this->assertSame(ReservationStatus::Rejected, $rejected->status);
        $this->assertSame('Merkez o saatte etkinlik icin kapali.', $rejected->reject_reason);
        $this->assertSame($admin->id, $rejected->decided_by);

        // Slotlar silinmeli ki saatler serbest kalsin
        $this->assertSame(0, $rejected->slots()->count());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reservation.rejected',
            'user_id' => $admin->id,
        ]);
    }

    public function test_gerekcesiz_ret_kabul_edilmez(): void
    {
        $reservation = $this->pendingReservation();

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('gerekçesi');

        $this->service->reject($reservation, $this->admin(), '  ');
    }

    public function test_reddedilen_saatler_yeniden_randevulanabilir(): void
    {
        $admin = $this->admin();

        // 10 bilgisayarin hepsini ayni saatler icin doldur
        $reservations = [];

        for ($i = 0; $i < 10; $i++) {
            $reservations[] = $this->pendingReservation();
        }

        // Hepsi doluyken yeni talep gecmemeli
        try {
            $this->pendingReservation();
            $this->fail('Butun cihazlar doluyken talep kabul edildi');
        } catch (ReservationException) {
            // beklenen
        }

        // Birini reddet
        $this->service->reject($reservations[0], $admin, 'Ogrenci baska saate kaydirildi.');

        // Artik bir cihaz bos olmali
        $yeni = $this->pendingReservation();

        $this->assertSame(ReservationStatus::Pending, $yeni->status);
        $this->assertSame(3, $yeni->slots()->count());
    }

    // --------------------------------------------------------------- iptal

    public function test_ogrenci_kendi_randevusunu_iptal_eder(): void
    {
        $student = $this->student();
        $reservation = $this->pendingReservation($student);

        $cancelled = $this->service->cancel($reservation, $student);

        $this->assertSame(ReservationStatus::Cancelled, $cancelled->status);
        $this->assertSame($student->id, $cancelled->cancelled_by);
        $this->assertSame(0, $cancelled->slots()->count());

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reservation.cancelled',
            'user_id' => $student->id,
        ]);
    }

    public function test_son_iptal_suresi_gectiyse_ogrenci_iptal_edemez(): void
    {
        Setting::put('cancellation_deadline_hours', 2);

        $student = $this->student();
        $reservation = $this->pendingReservation($student);

        // Randevuyu 1 saat sonraya cek: 2 saatlik iptal suresi gecmis olur
        $reservation->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
        ]);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('iptal edilemez');

        $this->service->cancel($reservation->refresh(), $student);
    }

    public function test_yonetici_sure_gecse_de_iptal_edebilir(): void
    {
        Setting::put('cancellation_deadline_hours', 2);

        $reservation = $this->pendingReservation();

        $reservation->update([
            'starts_at' => now()->addHour(),
            'ends_at' => now()->addHours(2),
        ]);

        $cancelled = $this->service->cancel($reservation->refresh(), $this->admin());

        $this->assertSame(ReservationStatus::Cancelled, $cancelled->status);
        $this->assertSame(0, $cancelled->slots()->count());
    }

    public function test_ogrenci_baskasinin_randevusunu_iptal_edemez(): void
    {
        $reservation = $this->pendingReservation();

        // Yetki hatasi: "iptal edilemez" degil, "yetkin yok" demeli -
        // ikisi farkli sorunlar ve mesajlari da farkli olmali
        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('yetkin yok');

        $this->service->cancel($reservation, $this->student());
    }

    public function test_iptal_edilen_randevu_tekrar_iptal_edilemez(): void
    {
        $student = $this->student();
        $reservation = $this->pendingReservation($student);

        $this->service->cancel($reservation, $student);

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('iptal edilemez');

        $this->service->cancel($reservation->refresh(), $student);
    }

    public function test_reddedilen_randevu_iptal_edilemez(): void
    {
        $student = $this->student();
        $reservation = $this->pendingReservation($student);

        $this->service->reject($reservation, $this->admin(), 'Cihaz bakima alindi.');

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('iptal edilemez');

        $this->service->cancel($reservation->refresh(), $student);
    }
}
