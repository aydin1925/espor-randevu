<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    /** Tum randevulari listeleyebilme: yalnizca personel. */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    /**
     * Ogrenci kendi randevusunu, personel her randevuyu gorebilir.
     *
     * Personelin gordugu sey randevunun tamami: ogrencinin adi, telefonu
     * ve numarasi dahil. Kapida "randevum var" diyen kisiyi dogrulamak
     * moderatorun isi oldugu icin bu bilgiler role gore kisilmiyor.
     * KVKK aydinlatma metninde "verilerinize kimler erisir" satiri bu
     * uc rolu de kapsamak zorunda.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isStaff() || $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Onay/ret YETKISI.
     *
     * Talebin hala bekleyip beklemedigi bilerek buraya konmaz. Yetki
     * "kim oldugun" sorusudur, durum "neyin oldugu" sorusu. Ikisi ayni
     * yerde olursa, bayat bir sayfadan onaylamaya calisan yonetici
     * "yetkin yok" (403) hatasi alir; dogru mesaj ise "bu talep zaten
     * karara baglanmis" olmali. Durum kontrolu ReservationService'te.
     */
    public function decide(User $user, Reservation $reservation): bool
    {
        return $user->hasAbility(Ability::DecideReservation);
    }

    /**
     * Iptal YETKISI: yetkili personel her randevuyu, ogrenci yalnizca
     * kendi randevusunu iptal edebilir.
     *
     * Son iptal suresi ve randevunun sonuclanmis olmasi burada KONTROL
     * EDILMEZ; onlar durum sorusudur ve ReservationService'te ele alinir.
     * Boylece ogrenci "yetkin yok" yerine "randevuya 2 saatten az kaldi"
     * gibi dogru mesaji gorur.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->hasAbility(Ability::CancelReservation)
            || $reservation->user_id === $user->id;
    }
}
