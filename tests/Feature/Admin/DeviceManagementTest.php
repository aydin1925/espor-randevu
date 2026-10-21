<?php

namespace Tests\Feature\Admin;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Enums\UserRole;
use App\Livewire\Admin\Devices\Index;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeviceManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(): Device
    {
        return Device::create([
            'code' => 'PC-01',
            'type' => DeviceType::Pc,
            'capacity' => 1,
            'status' => DeviceStatus::Active,
            'sort_order' => 1,
        ]);
    }

    public function test_ogrenci_panele_giremez(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/panel/cihazlar')->assertForbidden();
    }

    public function test_askiya_alinmis_admin_panele_giremez(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        $this->actingAs($admin)->get('/panel/cihazlar')->assertForbidden();
    }

    public function test_personel_cihaz_listesini_gorur(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->createDevice();

        $this->actingAs($admin)
            ->get('/panel/cihazlar')
            ->assertOk()
            ->assertSee('PC-01');
    }

    public function test_durum_degisikligi_kaydedilir_ve_loglanir(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $device = $this->createDevice();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('edit', $device->id)
            ->set('status', DeviceStatus::Maintenance->value)
            ->set('statusNote', 'Anakart arizasi')
            ->call('save')
            ->assertHasNoErrors();

        $device->refresh();

        $this->assertSame(DeviceStatus::Maintenance, $device->status);
        $this->assertSame('Anakart arizasi', $device->status_note);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'device.status_changed',
            'user_id' => $admin->id,
            'actor_role' => UserRole::Admin->value,
            'subject_type' => Device::class,
            'subject_id' => $device->id,
        ]);
    }

    public function test_bakimdaki_cihaz_randevulanabilir_listesinden_cikar(): void
    {
        $device = $this->createDevice();

        $this->assertSame(1, Device::bookable()->count());

        $device->update(['status' => DeviceStatus::Maintenance]);

        $this->assertSame(0, Device::bookable()->count());
    }

    public function test_degisiklik_yoksa_log_yazilmaz(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $device = $this->createDevice();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('edit', $device->id)
            ->call('save');

        $this->assertDatabaseCount('activity_logs', 0);
    }
}
