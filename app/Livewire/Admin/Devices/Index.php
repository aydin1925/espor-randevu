<?php

namespace App\Livewire\Admin\Devices;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Services\ActivityLogger;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cihazlar')]
class Index extends Component
{
    use AuthorizesRequests;

    public ?int $editingId = null;

    public string $editingCode = '';

    public string $status = '';

    public string $statusNote = '';

    public string $savedMessage = '';

    /** Durum degistirme penceresini acar. */
    public function edit(int $deviceId): void
    {
        $device = Device::findOrFail($deviceId);
        $this->authorize('update', $device);

        $this->editingId = $device->id;
        $this->editingCode = $device->displayName();
        $this->status = $device->status->value;
        $this->statusNote = $device->status_note ?? '';
        $this->savedMessage = '';

        Flux::modal('device-status')->show();
    }

    /** Yeni durumu kaydeder ve degisikligi loglar. */
    public function save(ActivityLogger $logger): void
    {
        $device = Device::findOrFail($this->editingId);
        $this->authorize('update', $device);

        $this->validate([
            'status' => ['required', Rule::enum(DeviceStatus::class)],
            'statusNote' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $device->status;
        $newStatus = DeviceStatus::from($this->status);
        $newNote = $this->statusNote !== '' ? $this->statusNote : null;

        // Gercek bir degisiklik yoksa log satiri uretme
        if ($oldStatus === $newStatus && $device->status_note === $newNote) {
            Flux::modal('device-status')->close();

            return;
        }

        $device->update([
            'status' => $newStatus,
            'status_note' => $newNote,
        ]);

        $logger->log(
            action: 'device.status_changed',
            subject: $device,
            description: $device->code.' durumu "'.$oldStatus->label().'" → "'.$newStatus->label().'" olarak değiştirildi.',
            meta: [
                'from' => $oldStatus->value,
                'to' => $newStatus->value,
                'note' => $newNote,
            ],
        );

        $this->savedMessage = $device->code.' güncellendi: '.$newStatus->label();

        Flux::modal('device-status')->close();
        $this->reset('editingId', 'editingCode', 'status', 'statusNote');
    }

    public function render(): View
    {
        $this->authorize('viewAny', Device::class);

        return view('livewire.admin.devices.index', [
            'devices' => Device::orderBy('sort_order')->get(),
            'statuses' => DeviceStatus::cases(),
        ]);
    }
}
