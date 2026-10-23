<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\UserRole;
use App\Jobs\SendTelegramMessage;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationApproved;
use App\Notifications\ReservationRejected;
use App\Services\ReservationService;
use App\Services\TelegramNotifier;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private ReservationService $service;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->service = app(ReservationService::class);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function reservation(): Reservation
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

    public function test_yeni_talep_telegram_isini_kuyruga_atar(): void
    {
        Queue::fake();

        $reservation = $this->reservation();

        Queue::assertPushed(
            SendTelegramMessage::class,
            fn (SendTelegramMessage $job): bool => str_contains($job->message, '#'.$reservation->id)
                && str_contains($job->message, $this->student->name),
        );
    }

    public function test_onay_ogrenciye_mail_gonderir(): void
    {
        $reservation = $this->reservation();

        Notification::fake();

        $this->service->approve($reservation, $this->admin);

        Notification::assertSentTo($this->student, ReservationApproved::class);
        Notification::assertNotSentTo($this->admin, ReservationApproved::class);
    }

    public function test_ret_maili_gerekceyi_tasir(): void
    {
        $reservation = $this->reservation();

        Notification::fake();

        $this->service->reject($reservation, $this->admin, 'O saatte turnuva var.');

        Notification::assertSentTo(
            $this->student,
            ReservationRejected::class,
            function (ReservationRejected $notification) {
                $mail = $notification->toMail($this->student);

                return collect($mail->introLines)
                    ->contains(fn (string $line): bool => str_contains($line, 'O saatte turnuva var.'));
            },
        );
    }

    public function test_iptal_maili_gondermez(): void
    {
        $reservation = $this->reservation();

        Notification::fake();

        $this->service->cancel($reservation, $this->student);

        Notification::assertNothingSent();
    }

    public function test_telegram_ayarlanmamissa_sessizce_atlanir(): void
    {
        config(['espor.telegram.bot_token' => null, 'espor.telegram.chat_id' => null]);

        Http::fake();

        $this->assertFalse(app(TelegramNotifier::class)->send('deneme'));

        Http::assertNothingSent();
    }

    public function test_telegram_hatasi_istisna_firlatmaz(): void
    {
        config([
            'espor.telegram.bot_token' => 'test-token',
            'espor.telegram.chat_id' => '123',
        ]);

        Http::fake(['api.telegram.org/*' => Http::response('nope', 500)]);

        // Hata firlatmamali, yalnizca false donmeli
        $this->assertFalse(app(TelegramNotifier::class)->send('deneme'));
    }

    /**
     * Bildirim randevunun yan etkisidir, sarti degil: Telegram tamamen
     * cokse bile randevu olusmali.
     */
    public function test_telegram_coktugunde_randevu_yine_de_olusur(): void
    {
        config([
            'espor.telegram.bot_token' => 'test-token',
            'espor.telegram.chat_id' => '123',
        ]);

        Http::fake(['api.telegram.org/*' => Http::response('down', 503)]);

        $reservation = $this->reservation();

        $this->assertNotNull($reservation->id);
        $this->assertSame(2, $reservation->slots()->count());
    }
}
