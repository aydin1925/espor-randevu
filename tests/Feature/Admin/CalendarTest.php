<?php

namespace Tests\Feature\Admin;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Livewire\Admin\Calendar\Index;
use App\Models\CalendarBlock;
use App\Models\Device;
use App\Models\OpeningHour;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ReservationCancelledByCenter;
use App\Services\AvailabilityService;
use App\Services\ReservationService;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    private ReservationService $reservations;

    private CarbonImmutable $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        // Telegram isini sahte tut; bildirim iddialari Notification::fake ile
        // test icinde ayrica kuruluyor.
        Queue::fake();

        $this->reservations = app(ReservationService::class);
        $this->tomorrow = CarbonImmutable::parse('tomorrow')->setTime(20, 0);
    }

    private function reservation(): Reservation
    {
        return $this->reservations->create($this->student, [
            'starts_at' => $this->tomorrow,
            'ends_at' => $this->tomorrow->addHours(2),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    public function test_ogrenci_takvim_paneline_giremez(): void
    {
        $this->actingAs($this->student)->get('/panel/takvim')->assertForbidden();
    }

    public function test_yonetici_takvimi_gorur(): void
    {
        $this->actingAs($this->admin)
            ->get('/panel/takvim')
            ->assertOk()
            ->assertSee('Haftalık çalışma saatleri');
    }

    public function test_calisma_saatleri_kaydedilir(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('hours.1.opens_hour', 9)
            ->set('hours.1.closes_hour', 23)
            ->call('saveHours')
            ->assertSee('kaydedildi');

        $rule = OpeningHour::where('weekday', 1)->first();

        $this->assertSame(9, $rule->opens_hour);
        $this->assertSame(23, $rule->closes_hour);
    }

    public function test_kapanis_saati_acilistan_once_olamaz(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('hours.1.opens_hour', 20)
            ->set('hours.1.closes_hour', 10)
            ->call('saveHours')
            ->assertSee('sonra olmalı');
    }

    public function test_cakisan_randevu_yoksa_kapanis_dogrudan_eklenir(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Turnuva')
            ->call('prepareBlock')
            ->assertSee('Kapanış eklendi');

        $this->assertSame(1, CalendarBlock::count());
    }

    public function test_cakisan_randevu_varsa_once_onay_istenir(): void
    {
        $reservation = $this->reservation();

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Turnuva')
            ->call('prepareBlock')
            ->assertCount('pendingConflicts', 1);

        // Onay verilmedigi icin ne kapanis ne iptal olmali
        $this->assertSame(0, CalendarBlock::count());
        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }

    public function test_onaydan_sonra_randevular_iptal_edilir_ve_bildirilir(): void
    {
        Notification::fake();

        $reservation = $this->reservation();
        $this->reservations->approve($reservation, $this->admin);

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Elektrik kesintisi')
            ->call('prepareBlock')
            ->call('confirmBlock')
            ->assertSee('1 randevu iptal edildi');

        $reservation->refresh();

        $this->assertSame(ReservationStatus::Cancelled, $reservation->status);
        $this->assertSame('Elektrik kesintisi', $reservation->cancel_reason);
        $this->assertSame(0, $reservation->slots()->count());

        Notification::assertSentTo($this->student, ReservationCancelledByCenter::class);
    }

    public function test_tek_cihazlik_kapanis_digerlerini_etkilemez(): void
    {
        $pcDevice = Device::where('code', 'PC-05')->first();

        $reservation = $this->reservation();   // PC-01'e atanir

        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockDeviceId', (string) $pcDevice->id)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Anakart arızası')
            ->call('prepareBlock');

        // PC-05 kapandi ama randevu PC-01'de, dokunulmamali
        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
        $this->assertSame(1, CalendarBlock::count());
    }

    public function test_kapanis_randevu_alinmasini_engeller(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Turnuva')
            ->call('prepareBlock');

        $availability = app(AvailabilityService::class);

        $this->assertSame([], $availability->openHours($this->tomorrow->toDateString()));
    }

    public function test_kapanis_kaldirilinca_saatler_acilir(): void
    {
        $component = Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', 'Turnuva')
            ->call('prepareBlock');

        $block = CalendarBlock::first();

        $component->call('deleteBlock', $block->id)
            ->assertSee('yeniden randevuya açıldı');

        $this->assertSame(0, CalendarBlock::count());

        $availability = app(AvailabilityService::class);
        $this->assertNotSame([], $availability->openHours($this->tomorrow->toDateString()));
    }

    public function test_sebep_zorunlu(): void
    {
        Livewire::actingAs($this->admin)
            ->test(Index::class)
            ->set('blockStartsOn', $this->tomorrow->toDateString())
            ->set('blockEndsOn', $this->tomorrow->toDateString())
            ->set('blockReason', '')
            ->call('prepareBlock')
            ->assertHasErrors('blockReason');

        $this->assertSame(0, CalendarBlock::count());
    }
}
