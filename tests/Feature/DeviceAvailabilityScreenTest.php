<?php

namespace Tests\Feature;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Enums\UserRole;
use App\Livewire\Reservations\Create;
use App\Models\Device;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DeviceSeeder;
use Database\Seeders\OpeningHourSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Randevu ekranindaki cihaz turu dugmeleri envanteri yansitiyor mu?
 *
 * Eskiden tur listesi blade icinde sabit yaziliydi: merkezde randevuya
 * acik tek bir konsol bile olmasa "PlayStation" dugmesi gorunuyor,
 * ogrenci tikliyor ve bos bir takvimle karsilasiyordu. Hata vermiyordu,
 * sadece anlamsizdi - bu yuzden testle sabitlendi.
 */
class DeviceAvailabilityScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DeviceSeeder::class);
        $this->seed(OpeningHourSeeder::class);
        $this->seed(SettingSeeder::class);

        $this->travelTo(CarbonImmutable::parse('today')->setTime(8, 0));

        Queue::fake();

        $this->student = User::factory()->create(['role' => UserRole::Student]);
    }

    private function deactivate(DeviceType $type): void
    {
        Device::query()
            ->where('type', $type)
            ->update(['status' => DeviceStatus::Inactive]);
    }

    public function test_both_types_are_offered_when_both_are_bookable(): void
    {
        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertSee('Bilgisayar')
            ->assertSee('PlayStation');
    }

    public function test_playstation_disappears_when_no_console_is_bookable(): void
    {
        $this->deactivate(DeviceType::Console);

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertSee('Bilgisayar')
            ->assertDontSee('PlayStation');
    }

    /**
     * Varsayilan tur 'pc'. Bilgisayarlar kapaliysa ekran acilirken
     * konsola geciyor; yoksa ogrenci kendisinin secmedigi, kapali bir
     * turun bos takvimine bakiyor.
     */
    public function test_selection_moves_to_the_open_type_when_the_default_is_closed(): void
    {
        $this->deactivate(DeviceType::Pc);

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertSet('deviceType', 'console')
            ->assertSee('PlayStation')
            // Dugmenin kendisi gitmis olmali. Metin yerine aria-label
            // araniyor: "Bilgisayar" kelimesi ogrencinin bolum adinda
            // da gecebilir, o zaman test yanlis yere bakardi.
            ->assertDontSee('Bilgisayar seç');
    }

    public function test_screen_explains_itself_when_nothing_is_bookable(): void
    {
        $this->deactivate(DeviceType::Pc);
        $this->deactivate(DeviceType::Console);

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertSee('Şu anda randevuya açık cihaz yok');
    }

    /** Maintenance de randevuya kapali sayilir, yalnizca Active acik. */
    public function test_devices_in_maintenance_are_not_offered(): void
    {
        Device::query()
            ->where('type', DeviceType::Console)
            ->update(['status' => DeviceStatus::Maintenance]);

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertDontSee('PlayStation');
    }

    /** Dugmede kac cihaz oldugu yaziyor: kapasiteyi tiklamadan gostermek icin. */
    public function test_button_shows_how_many_devices_are_open(): void
    {
        $adet = Device::query()->bookable()->where('type', DeviceType::Pc)->count();

        Livewire::actingAs($this->student)
            ->test(Create::class)
            ->assertSee($adet.' istasyon');
    }
}
