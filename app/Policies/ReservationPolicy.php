<?php

namespace App\Policies;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;

class ReservationPolicy
{
    /** Ogrenci kendi randevusunu, personel her randevuyu gorebilir. */
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /** Onay/ret yetkisi: sadece personel ve sadece bekleyen talepler icin. */
    public function decide(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() && $reservation->status === ReservationStatus::Pending;
    }

    /**
     * Iptal: personel her zaman, ogrenci ise kendi randevusunu
     * ayarlardaki son iptal suresi dolmadan iptal edebilir.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        if ($reservation->status->isFinal()) {
            return false;
        }

        if ($user->isStaff()) {
            return true;
        }

        if ($reservation->user_id !== $user->id) {
            return false;
        }

        $deadlineHours = (int) Setting::get('cancellation_deadline_hours', 2);

        return now()->addHours($deadlineHours)->lessThanOrEqualTo($reservation->starts_at);
    }
}
