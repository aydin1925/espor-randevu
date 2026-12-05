<?php

namespace App\Livewire\Admin\Reservations;

use App\Enums\ReservationStatus;
use App\Exceptions\ReservationException;
use App\Models\Device;
use App\Models\Reservation;
use App\Services\ReservationService;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Yoneticinin bekleyen talepleri karara bagladigi ekran.
 *
 * Karar verme kurallarinin tamami ReservationService'te; bu bilesen
 * yalnizca servisi cagirip sonucu gosterir. Ayni talebi iki yonetici
 * ayni anda karara baglamaya calisirsa servis ikincisini reddeder.
 */
#[Title('Randevular')]
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    /** 'pending' | 'all' */
    public string $filter = 'pending';

    public ?int $rejectingId = null;

    public string $rejectingLabel = '';

    public string $rejectReason = '';

    public string $message = '';

    public string $errorMessage = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function approve(int $reservationId, ReservationService $reservations): void
    {
        $this->clearMessages();

        $reservation = Reservation::findOrFail($reservationId);
        $this->authorize('decide', $reservation);

        try {
            $reservations->approve($reservation, Auth::user());
        } catch (ReservationException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->message = "#{$reservation->id} onaylandı.";
    }

    public function startReject(int $reservationId): void
    {
        $this->clearMessages();

        $reservation = Reservation::with('user')->findOrFail($reservationId);
        $this->authorize('decide', $reservation);

        $this->rejectingId = $reservation->id;
        $this->rejectingLabel = sprintf(
            '#%d · %s · %s',
            $reservation->id,
            $reservation->user?->name ?? '—',
            $reservation->starts_at->format('d.m.Y H:i'),
        );
        $this->rejectReason = '';

        Flux::modal('reject-reservation')->show();
    }

    public function reject(ReservationService $reservations): void
    {
        $reservation = Reservation::findOrFail($this->rejectingId);
        $this->authorize('decide', $reservation);

        try {
            $reservations->reject($reservation, Auth::user(), $this->rejectReason);
        } catch (ReservationException $exception) {
            // Pencere acik kalir, gerekce kaybolmaz
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->message = "#{$reservation->id} reddedildi, saatler serbest bırakıldı.";

        Flux::modal('reject-reservation')->close();
        $this->reset('rejectingId', 'rejectingLabel', 'rejectReason');
    }

    private function clearMessages(): void
    {
        $this->message = '';
        $this->errorMessage = '';
    }

    public function render(): View
    {
        $this->authorize('viewAny', Reservation::class);

        $query = Reservation::query()
            // Tek sorguda iliskili kayitlari da cek: liste 20 satirsa
            // bunlar olmadan her satir icin ayri sorgu acilirdi.
            ->with(['user', 'people', 'slots.device', 'decidedBy'])
            ->latest('created_at');

        if ($this->filter === 'pending') {
            $query->pending();
        }

        $pendingCount = Reservation::pending()->count();

        return view('livewire.admin.reservations.index', [
            'reservations' => $query->paginate(15),
            'pendingCount' => $pendingCount,
            'allCount' => Reservation::count(),
            // Bugun merkeze kac onayli randevu var. Tarih karsilastirmasi
            // whereDate ile: duz esitlik surucuye gore sessizce bos doner.
            'todayCount' => Reservation::query()
                ->where('status', ReservationStatus::Approved)
                ->whereDate('starts_at', now()->toDateString())
                ->count(),
            // Randevuya kapali cihaz sayisi (bakimda + pasif). Doluluk
            // yuzdesi bilerek yok: durust bir doluluk hesabi acik saat x
            // cihaz uzerinden yapilmali, tek sayiya sigdirinca yaniltir.
            'offlineDevices' => Device::count() - Device::bookable()->count(),
            'statuses' => ReservationStatus::class,
        ]);
    }
}
