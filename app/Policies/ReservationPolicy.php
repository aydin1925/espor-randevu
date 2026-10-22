<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;

class ReservationPolicy
{
    /** Tum randevulari listeleyebilme: yalnizca personel. */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /** Ogrenci kendi randevusunu, personel her randevuyu gorebilir. */
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Onay/ret YETKISI: sadece personel.
     *
     * Talebin hala bekleyip beklemedigi bilerek buraya konmaz. Yetki
     * "kim oldugun" sorusudur, durum "neyin oldugu" sorusu. Ikisi ayni
     * yerde olursa, bayat bir sayfadan onaylamaya calisan yonetici
     * "yetkin yok" (403) hatasi alir; dogru mesaj ise "bu talep zaten
     * karara baglanmis" olmali. Durum kontrolu ReservationService'te.
     */
    public function decide(User $user, Reservation $reservation): bool
    {
        return $user->isStaff();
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
