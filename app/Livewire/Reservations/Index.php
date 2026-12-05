<?php

namespace App\Livewire\Reservations;

use App\Exceptions\ReservationException;
use App\Models\Feedback;
use App\Models\Reservation;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\ReservationService;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    public ?int $ratingReservationId = null;

    public int $rating = 5;

    public string $comment = '';

    public bool $isAnonymous = false;

    public function startRating(int $reservationId): void
    {
        $this->message = '';
        $this->errorMessage = '';

        $reservation = Reservation::query()
            ->where('user_id', Auth::id())
            ->findOrFail($reservationId);

        if (! $reservation->canBeRated()) {
            $this->errorMessage = 'Bu randevu için değerlendirme yapılamaz.';

            return;
        }

        $this->ratingReservationId = $reservation->id;
        $this->rating = 5;
        $this->comment = '';
        $this->isAnonymous = false;
        $this->resetValidation();

        Flux::modal('rate-reservation')->show();
    }

    public function submitRating(ActivityLogger $logger): void
    {
        $reservation = Reservation::query()
            ->where('user_id', Auth::id())
            ->findOrFail($this->ratingReservationId);

        if (! $reservation->canBeRated()) {
            $this->errorMessage = 'Bu randevu için değerlendirme yapılamaz.';
            Flux::modal('rate-reservation')->close();

            return;
        }

        $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], attributes: [
            'rating' => 'puan',
            'comment' => 'yorum',
        ]);

        DB::transaction(function () use ($reservation): void {
            Feedback::create([
                /*
                 * Anonimse ne kullanici ne randevu baglanir. Biri bile
                 * saklansaydi yonetici yazani bulabilirdi ve "anonim"
                 * sozu yalan olurdu.
                 */
                'reservation_id' => $this->isAnonymous ? null : $reservation->id,
                'user_id' => $this->isAnonymous ? null : $reservation->user_id,
                'rating' => $this->rating,
                'comment' => $this->comment !== '' ? $this->comment : null,
                'is_anonymous' => $this->isAnonymous,
                'status' => 'pending',
            ]);

            // Damga her durumda randevuya konur: tek degerlendirme kurali
            // anonimlikten bagimsiz calismali.
            $reservation->update(['feedback_given_at' => now()]);
        });

        $logger->log(
            action: 'feedback.submitted',
            // Anonimse hangi randevuya ait oldugu LOGA da yazilmaz
            subject: $this->isAnonymous ? null : $reservation,
            description: $this->isAnonymous
                ? 'Anonim geri bildirim gonderildi.'
                : '#'.$reservation->id.' numarali randevu icin geri bildirim gonderildi.',
            actor: $this->isAnonymous ? null : Auth::user(),
            // actor: null YETMEZ - o "oturumdakini kullan" demek.
            anonymous: $this->isAnonymous,
        );

        Flux::modal('rate-reservation')->close();
        $this->reset('ratingReservationId', 'comment', 'isAnonymous');
        $this->message = 'Değerlendirmen için teşekkürler.';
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
            'counts' => $this->counts(),
        ]);
    }

    /**
     * Filtre ciplerinin yanindaki sayilar.
     *
     * Tek sorguda toplayip "gecmis = toplam - yaklasan" demek mumkundu,
     * ama bilerek yapmadim: sayilar listeyle AYNI kosulu kullanmali.
     * Ayri bir ifade yazarsak ikisi zamanla birbirinden ayrilabilir ve
     * cipte 3 yazarken listede 2 kayit cikar.
     *
     * @return array{all: int, upcoming: int, past: int}
     */
    private function counts(): array
    {
        $mine = fn () => Reservation::query()->where('user_id', Auth::id());

        return [
            'all' => $mine()->count(),
            'upcoming' => $mine()->where('ends_at', '>=', now())->count(),
            'past' => $mine()->where('ends_at', '<', now())->count(),
        ];
    }
}
