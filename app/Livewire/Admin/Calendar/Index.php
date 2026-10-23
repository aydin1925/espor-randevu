<?php

namespace App\Livewire\Admin\Calendar;

use App\Models\CalendarBlock;
use App\Models\Device;
use App\Models\OpeningHour;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use App\Services\CalendarBlockService;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Calisma takvimi yonetimi: haftalik acilis saatleri ve kapanislar.
 *
 * Kapanis eklemek iki adimli: once cakisan randevular sayilir, onay
 * alinirsa kapanis eklenir ve o randevular iptal edilir.
 */
#[Title('Takvim')]
class Index extends Component
{
    use AuthorizesRequests;

    /** @var array<int, array{opens_hour: int|null, closes_hour: int|null, is_closed: bool}> */
    public array $hours = [];

    public string $blockDeviceId = '';

    public string $blockStartsOn = '';

    public string $blockEndsOn = '';

    public bool $blockWholeDay = true;

    public ?int $blockStartsHour = null;

    public ?int $blockEndsHour = null;

    public string $blockReason = '';

    public string $message = '';

    public string $errorMessage = '';

    /** @var array<int, array{id: int, label: string}> */
    public array $pendingConflicts = [];

    public const WEEKDAYS = [
        1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe',
        5 => 'Cuma', 6 => 'Cumartesi', 0 => 'Pazar',
    ];

    public function mount(): void
    {
        foreach (OpeningHour::all() as $rule) {
            $this->hours[$rule->weekday] = [
                'opens_hour' => $rule->opens_hour,
                'closes_hour' => $rule->closes_hour,
                'is_closed' => $rule->is_closed,
            ];
        }

        $this->blockStartsOn = now()->toDateString();
        $this->blockEndsOn = now()->toDateString();
    }

    // ------------------------------------------------- calisma saatleri

    public function saveHours(ActivityLogger $logger): void
    {
        $this->authorize('viewAny', Reservation::class);
        $this->clearMessages();

        foreach ($this->hours as $weekday => $values) {
            $opens = (int) $values['opens_hour'];
            $closes = (int) $values['closes_hour'];

            if (! $values['is_closed'] && $closes <= $opens) {
                $this->errorMessage = self::WEEKDAYS[$weekday].' için kapanış saati açılıştan sonra olmalı.';

                return;
            }

            OpeningHour::where('weekday', $weekday)->update([
                'opens_hour' => $opens,
                'closes_hour' => $closes,
                'is_closed' => (bool) $values['is_closed'],
            ]);
        }

        $logger->log(
            action: 'opening_hours.updated',
            description: 'Haftalık çalışma saatleri güncellendi.',
            actor: Auth::user(),
        );

        $this->message = 'Çalışma saatleri kaydedildi.';
    }

    // ------------------------------------------------------- kapanislar

    /** Once cakisan randevulari sayar, varsa onay penceresi acar. */
    public function prepareBlock(CalendarBlockService $blocks): void
    {
        $this->authorize('viewAny', Reservation::class);
        $this->clearMessages();

        $this->validate([
            'blockStartsOn' => ['required', 'date'],
            'blockEndsOn' => ['required', 'date', 'after_or_equal:blockStartsOn'],
            'blockReason' => ['required', 'string', 'min:3', 'max:255'],
            'blockStartsHour' => ['nullable', 'integer', 'min:0', 'max:23'],
            'blockEndsHour' => ['nullable', 'integer', 'min:1', 'max:24', 'gt:blockStartsHour'],
        ], attributes: [
            'blockStartsOn' => 'başlangıç tarihi',
            'blockEndsOn' => 'bitiş tarihi',
            'blockReason' => 'sebep',
        ]);

        $conflicts = $blocks->conflictingReservations($this->blockData());

        if ($conflicts->isEmpty()) {
            $this->storeBlock($blocks);

            return;
        }

        $this->pendingConflicts = $conflicts->map(fn (Reservation $reservation): array => [
            'id' => $reservation->id,
            'label' => sprintf(
                '#%d · %s · %s',
                $reservation->id,
                $reservation->user?->name ?? '—',
                $reservation->starts_at->format('d.m.Y H:i'),
            ),
        ])->all();

        Flux::modal('confirm-block')->show();
    }

    public function confirmBlock(CalendarBlockService $blocks): void
    {
        $this->authorize('viewAny', Reservation::class);

        $this->storeBlock($blocks);

        Flux::modal('confirm-block')->close();
        $this->pendingConflicts = [];
    }

    private function storeBlock(CalendarBlockService $blocks): void
    {
        $cancelled = count($this->pendingConflicts);

        $blocks->create($this->blockData(), Auth::user());

        $this->message = $cancelled > 0
            ? "Kapanış eklendi. {$cancelled} randevu iptal edildi ve öğrencilere bildirildi."
            : 'Kapanış eklendi.';

        $this->reset('blockReason', 'blockStartsHour', 'blockEndsHour', 'blockDeviceId');
        $this->blockWholeDay = true;
    }

    public function deleteBlock(int $blockId, CalendarBlockService $blocks): void
    {
        $this->authorize('viewAny', Reservation::class);
        $this->clearMessages();

        $block = CalendarBlock::findOrFail($blockId);
        $blocks->delete($block, Auth::user());

        $this->message = 'Kapanış kaldırıldı, saatler yeniden randevuya açıldı.';
    }

    /** @return array<string, mixed> */
    private function blockData(): array
    {
        return [
            'device_id' => $this->blockDeviceId !== '' ? (int) $this->blockDeviceId : null,
            'starts_on' => $this->blockStartsOn,
            'ends_on' => $this->blockEndsOn,
            'starts_hour' => $this->blockWholeDay ? null : $this->blockStartsHour,
            'ends_hour' => $this->blockWholeDay ? null : $this->blockEndsHour,
            'reason' => $this->blockReason,
        ];
    }

    private function clearMessages(): void
    {
        $this->message = '';
        $this->errorMessage = '';
    }

    public function render(): View
    {
        $this->authorize('viewAny', Reservation::class);

        return view('livewire.admin.calendar.index', [
            'weekdays' => self::WEEKDAYS,
            'devices' => Device::orderBy('sort_order')->get(),
            'blocks' => CalendarBlock::with(['device', 'createdBy'])
                ->orderByDesc('starts_on')
                ->limit(50)
                ->get(),
        ]);
    }
}
