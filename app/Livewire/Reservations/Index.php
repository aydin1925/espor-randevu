<?php

namespace App\Livewire\Reservations;

use App\Exceptions\ReservationException;
use App\Models\Reservation;
use App\Models\Setting;
use App\Services\ReservationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Ogrencinin kendi randevularini gordugu ve iptal ettigi ekran.
 *
 * Sahiplik kontrolu IKI yerde: sorguda (baskasinin kaydi hic yuklenmez)
 * ve serviste (Gate). Sorgu filtresi tek basina yeterli gorunur ama
 * ileride biri findOrFail'i sade bir find ile degistirirse acik kalirdi.
 */
#[Title('Randevularım')]
class Index extends Component
{
    use WithPagination;

    /** 'upcoming' | 'past' | 'all' */
    public string $filter = 'upcoming';

    public string $message = '';

    public string $errorMessage = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function cancel(int $reservationId, ReservationService $reservations): void
    {
        $this->message = '';
        $this->errorMessage = '';

        // Sahiplik sorguda: baskasinin id'si gonderilirse kayit bulunamaz.
        $reservation = Reservation::query()
            ->where('user_id', Auth::id())
            ->findOrFail($reservationId);

        try {
            $reservations->cancel($reservation, Auth::user());
        } catch (ReservationException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->message = "#{$reservation->id} iptal edildi, saatler serbest bırakıldı.";
    }

    public function render(): View
    {
        $query = Reservation::query()
            ->where('user_id', Auth::id())
            ->with(['slots.device', 'people', 'decidedBy'])
            ->latest('starts_at');

        if ($this->filter === 'upcoming') {
            $query->where('ends_at', '>=', now());
        } elseif ($this->filter === 'past') {
            $query->where('ends_at', '<', now());
        }

        $reservations = $query->paginate(10);

        $service = app(ReservationService::class);
        $user = Auth::user();

        return view('livewire.reservations.index', [
            'reservations' => $reservations,
            // Iptal kuralinin tek kaynagi servis; ekran kendi kopyasini tutmaz
            'cancellable' => $reservations->mapWithKeys(
                fn (Reservation $reservation): array => [
                    $reservation->id => $service->canCancel($reservation, $user),
                ],
            )->all(),
            'deadlineHours' => (int) Setting::get('cancellation_deadline_hours', 2),
        ]);
    }
}
