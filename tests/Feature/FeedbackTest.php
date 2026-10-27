<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Feedbacks\Index as FeedbackIndex;
use App\Livewire\Reservations\Index as MyReservations;
use App\Models\Feedback;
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

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        Queue::fake();

        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function completedReservation(): Reservation
    {
        $start = CarbonImmutable::parse('tomorrow')->setTime(20, 0);

        $reservation = app(ReservationService::class)->create($this->student, [
            'starts_at' => $start,
            'ends_at' => $start->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);

        $reservation->update([
            'status' => ReservationStatus::Completed,
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
        ]);

        return $reservation->refresh();
    }

    // ------------------------------------------------------ kim yazabilir

    public function test_tamamlanan_randevu_degerlendirilebilir(): void
    {
        $this->assertTrue($this->completedReservation()->canBeRated());
    }

    public function test_bekleyen_randevu_degerlendirilemez(): void
    {
        $start = CarbonImmutable::parse('tomorrow')->setTime(20, 0);

        $reservation = app(ReservationService::class)->create($this->student, [
            'starts_at' => $start,
            'ends_at' => $start->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);

        $this->assertFalse($reservation->canBeRated());
    }

    public function test_baskasinin_randevusu_degerlendirilemez(): void
    {
        $reservation = $this->completedReservation();
        $digeri = User::factory()->create(['role' => UserRole::Student]);

        Livewire::actingAs($digeri)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->assertStatus(404);

        $this->assertSame(0, Feedback::count());
    }

    // ----------------------------------------------------- gonderim

    public function test_adiyla_geri_bildirim_gonderilir(): void
    {
        $reservation = $this->completedReservation();

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->set('rating', 4)
            ->set('comment', 'Bilgisayarlar hızlıydı.')
            ->set('isAnonymous', false)
            ->call('submitRating')
            ->assertHasNoErrors()
            ->assertSee('teşekkürler');

        $feedback = Feedback::first();

        $this->assertSame(4, $feedback->rating);
        $this->assertSame($this->student->id, $feedback->user_id);
        $this->assertSame($reservation->id, $feedback->reservation_id);
        $this->assertSame('pending', $feedback->status);
        $this->assertNotNull($reservation->refresh()->feedback_given_at);
    }

    /**
     * Anonim gonderimde kimlik izi KALMAMALI. Ne kullanici ne randevu
     * baglanir; biri bile saklansa yonetici yazani bulabilirdi.
     */
    public function test_anonim_gonderimde_kimlik_izi_kalmaz(): void
    {
        $reservation = $this->completedReservation();

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->set('rating', 2)
            ->set('comment', 'Klavye bozuktu.')
            ->set('isAnonymous', true)
            ->call('submitRating')
            ->assertHasNoErrors();

        $feedback = Feedback::first();

        $this->assertNull($feedback->user_id, 'Anonimde kullanici saklanmamali');
        $this->assertNull($feedback->reservation_id, 'Anonimde randevu saklanmamali');
        $this->assertTrue($feedback->is_anonymous);
        $this->assertSame('Anonim', $feedback->authorName());

        // Damga yine de konmali: tek degerlendirme kurali anonimlikten bagimsiz
        $this->assertNotNull($reservation->refresh()->feedback_given_at);
    }

    public function test_anonim_gonderim_loga_da_iz_birakmaz(): void
    {
        $reservation = $this->completedReservation();

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->set('isAnonymous', true)
            ->call('submitRating');

        $log = \App\Models\ActivityLog::where('action', 'feedback.submitted')->first();

        $this->assertNotNull($log);
        $this->assertNull($log->user_id, 'Log kullaniciyi isaretlememeli');
        $this->assertNull($log->subject_id, 'Log randevuyu isaretlememeli');
        $this->assertNull($log->ip, 'IP de kimlige goturur, yazilmamali');
        $this->assertNull($log->user_agent, 'Tarayici bilgisi de yazilmamali');
    }

    public function test_ayni_randevu_iki_kez_degerlendirilemez(): void
    {
        $reservation = $this->completedReservation();

        $component = Livewire::actingAs($this->student)->test(MyReservations::class);

        $component->call('startRating', $reservation->id)->call('submitRating');

        $component->call('startRating', $reservation->id)
            ->assertSee('değerlendirme yapılamaz');

        $this->assertSame(1, Feedback::count());
    }

    public function test_puan_araligi_zorunlu(): void
    {
        $reservation = $this->completedReservation();

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->set('rating', 9)
            ->call('submitRating')
            ->assertHasErrors('rating');

        $this->assertSame(0, Feedback::count());
    }

    // ---------------------------------------------------- moderasyon

    public function test_ogrenci_moderasyon_paneline_giremez(): void
    {
        $this->actingAs($this->student)->get('/panel/geri-bildirimler')->assertForbidden();
    }

    public function test_yeni_geri_bildirim_once_bekler(): void
    {
        $reservation = $this->completedReservation();

        Livewire::actingAs($this->student)
            ->test(MyReservations::class)
            ->call('startRating', $reservation->id)
            ->call('submitRating');

        $this->assertSame('pending', Feedback::first()->status);
        $this->assertSame(0, Feedback::approved()->count());
    }

    public function test_yonetici_onaylar(): void
    {
        $feedback = Feedback::create(['rating' => 5, 'comment' => 'Harika', 'status' => 'pending']);

        Livewire::actingAs($this->admin)
            ->test(FeedbackIndex::class)
            ->call('moderate', $feedback->id, 'approved')
            ->assertSee('onaylandı');

        $feedback->refresh();

        $this->assertSame('approved', $feedback->status);
        $this->assertSame($this->admin->id, $feedback->moderated_by);
        $this->assertDatabaseHas('activity_logs', ['action' => 'feedback.moderated']);
    }

    public function test_yonetici_gizler(): void
    {
        $feedback = Feedback::create(['rating' => 1, 'comment' => 'Uygunsuz', 'status' => 'pending']);

        Livewire::actingAs($this->admin)
            ->test(FeedbackIndex::class)
            ->call('moderate', $feedback->id, 'hidden');

        $this->assertSame('hidden', $feedback->refresh()->status);
    }

    public function test_gecersiz_durum_kabul_edilmez(): void
    {
        $feedback = Feedback::create(['rating' => 3, 'status' => 'pending']);

        Livewire::actingAs($this->admin)
            ->test(FeedbackIndex::class)
            ->call('moderate', $feedback->id, 'silindi');

        $this->assertSame('pending', $feedback->refresh()->status);
    }

    public function test_ortalama_yalnizca_onaylananlardan_hesaplanir(): void
    {
        Feedback::create(['rating' => 5, 'status' => 'approved']);
        Feedback::create(['rating' => 3, 'status' => 'approved']);
        Feedback::create(['rating' => 1, 'status' => 'pending']);

        $this->actingAs($this->admin)
            ->get('/panel/geri-bildirimler')
            ->assertOk()
            ->assertSee('4 / 5');
    }
}
