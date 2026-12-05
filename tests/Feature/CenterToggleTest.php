<?php

namespace Tests\Feature;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Exceptions\ReservationException;
use App\Livewire\Admin\Calendar\Index as CalendarScreen;
use App\Livewire\Reservations\Create as BookingScreen;
use App\Models\ActivityLog;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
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

/**
 * Merkezin ana salteri: "su anda randevu almiyoruz".
 *
 * Kapanislardan (calendar_blocks) ayri bir sey. Kapanisin tarihi,
 * sebebi ve iptal ettigi randevulari var; salterin hicbiri yok. Aktif
 * PS'i olmayan bir merkezin ihtiyaci olan sey ikincisiydi.
 *
 * Testler ekrani degil DAVRANISI olcuyor: salter kapaninca ogrencinin
 * ekrani bosalmali, servis talebi reddetmeli ve bunu birinin ekranda
 * unuttugu bir kontrole degil tek bir kaynaga borclu olmali.
 */
class CenterToggleTest extends TestCase
{
    use RefreshDatabase;

    private User $moderator;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SettingSeeder::class);
        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);

        $this->travelTo(CarbonImmutable::parse('today')->setTime(8, 0));

        Queue::fake();
        Notification::fake();

        $this->moderator = User::factory()->create(['role' => UserRole::Moderator]);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
    }

    private function closeCenter(): void
    {
        Livewire::actingAs($this->moderator)
            ->test(CalendarScreen::class)
            ->call('closeCenter');
    }

    // ------------------------------------------------------------ salter

    public function test_moderator_merkezi_kapatabilir(): void
    {
        $this->assertTrue((bool) Setting::get('reservations_open'));

        Livewire::actingAs($this->moderator)
            ->test(CalendarScreen::class)
            ->assertSet('centerOpen', true)
            ->call('closeCenter')
            ->assertSet('centerOpen', false);

        $this->assertFalse((bool) Setting::get('reservations_open'));
    }

    public function test_kapatmak_ve_acmak_islem_kaydina_yazilir(): void
    {
        $this->closeCenter();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'center.closed',
            'user_id' => $this->moderator->id,
        ]);

        Livewire::actingAs($this->moderator)
            ->test(CalendarScreen::class)
            ->call('openCenter');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'center.opened',
            'user_id' => $this->moderator->id,
        ]);
    }

    /** Ayni yone iki kez basmak ikinci kaydi yazmasin. */
    public function test_ayni_duruma_tekrar_basmak_kayit_yazmaz(): void
    {
        $screen = Livewire::actingAs($this->moderator)->test(CalendarScreen::class);

        $screen->call('closeCenter');
        $screen->call('closeCenter');

        $this->assertSame(1, ActivityLog::where('action', 'center.closed')->count());
    }

    // --------------------------------------------------------- ogrenci

    public function test_kapali_merkezde_hicbir_saat_acik_degil(): void
    {
        $bugun = CarbonImmutable::now()->toDateString();

        // Once acik: OpeningHourSeeder gunu 00-24 birakiyor.
        $this->assertNotSame([], (new AvailabilityService)->openHours($bugun));

        $this->closeCenter();

        $this->assertSame([], (new AvailabilityService)->openHours($bugun));
    }

    public function test_kapali_merkezde_gun_seridi_kapali_gorunur(): void
    {
        $this->closeCenter();

        $bugun = CarbonImmutable::now()->toDateString();
        $yuk = (new AvailabilityService)->dayLoad([$bugun], DeviceType::Pc);

        // 'closed' ile 'full' AYRI: ogrenci "yer yok" ile "merkez kapali"
        // arasindaki farki gorebilmeli.
        $this->assertSame('closed', $yuk[$bugun]['level']);
    }

    public function test_kapali_merkezde_ogrenci_ekrani_sebebi_yaziyor(): void
    {
        $this->closeCenter();

        Livewire::actingAs($this->student)
            ->test(BookingScreen::class)
            ->assertSee('Merkez şu anda randevuya kapalı');
    }

    public function test_acik_merkezde_o_uyari_gorunmez(): void
    {
        Livewire::actingAs($this->student)
            ->test(BookingScreen::class)
            ->assertDontSee('Merkez şu anda randevuya kapalı');
    }

    // ---------------------------------------------------------- servis

    /**
     * Ekran atlatilsa bile servis reddetmeli: Livewire metodlari
     * tarayicidan dogrudan cagrilabiliyor.
     */
    public function test_kapali_merkezde_servis_talebi_reddeder(): void
    {
        $this->closeCenter();

        $this->expectException(ReservationException::class);
        $this->expectExceptionMessage('Merkez şu anda randevuya kapalı.');

        app(ReservationService::class)->create($this->student, [
            'starts_at' => CarbonImmutable::now()->addHours(2)->startOfHour()->toDateTimeString(),
            'ends_at' => CarbonImmutable::now()->addHours(3)->startOfHour()->toDateTimeString(),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);
    }

    /**
     * Salter YENI talebi durdurur, var olani iptal etmez.
     *
     * Iptal etmek demek o ogrenciye sebep yazmak ve mail gondermek
     * demek; onun yeri kapanis ekrani. Salterin bunu sessizce yapmasi,
     * "bir dakika kapatip geri acayim" diyen birinin butun haftanin
     * randevularini silmesi anlamina gelirdi.
     */
    public function test_salter_onaylanmis_randevuyu_iptal_etmez(): void
    {
        $randevu = app(ReservationService::class)->create($this->student, [
            'starts_at' => CarbonImmutable::now()->addHours(2)->startOfHour()->toDateTimeString(),
            'ends_at' => CarbonImmutable::now()->addHours(3)->startOfHour()->toDateTimeString(),
            'device_type' => DeviceType::Pc,
            'device_count' => 1,
            'person_count' => 1,
            'people' => [],
        ]);

        $onayli = app(ReservationService::class)->approve($randevu, $this->moderator);

        $this->closeCenter();

        $onayli->refresh();

        $this->assertSame(ReservationStatus::Approved, $onayli->status);
        $this->assertSame(1, $onayli->slots()->count());
        $this->assertSame(1, Reservation::count());
    }

    /** Geri acmak saatleri de geri getirmeli; tek yonlu bir salter degil. */
    public function test_geri_acmak_saatleri_geri_getirir(): void
    {
        $bugun = CarbonImmutable::now()->toDateString();

        $this->closeCenter();
        $this->assertSame([], (new AvailabilityService)->openHours($bugun));

        Livewire::actingAs($this->moderator)
            ->test(CalendarScreen::class)
            ->call('openCenter');

        $this->assertNotSame([], (new AvailabilityService)->openHours($bugun));
    }
}
