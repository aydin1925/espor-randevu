<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;

/**
 * Kullanici yonetimi yetkileri.
 *
 * Tum kurallar TEK bir soruya indirgendi: "aktoru hedefin rolunu
 * atayabiliyor mu?" Cevap UserRole::assignableRoles() icinden geliyor,
 * yani yetki tablosundan turetiliyor; burada ikinci bir tablo yok.
 *
 * Bunun dogal sonuclari:
 *  - Yoneticinin atayabildigi roller ogrenci ve moderator, dolayisiyla
 *    bir baska yoneticiye veya super admine dokunamiyor.
 *  - Super admin baska bir super admine dokunamiyor; o hesap .env
 *    uzerinden kuruluyor ve panelden degistirilemiyor.
 *  - Kimse kendi rolunu degistiremiyor veya kendini askiya alamiyor:
 *    son super admin kendi yetkisini elinden alip sistemi kilitleyemez.
 */
class UserPolicy
{
    /** Kullanici listesini gorme: moderator atayabilen herkes. */
    public function viewAny(User $user): bool
    {
        return $user->hasAbility(Ability::ManageModerators);
    }

    /**
     * Hedef kullanici uzerinde islem yapmanin ortak kosulu.
     * Rol degistirme ve askiya alma ikisi de buradan geciyor.
     */
    public function manage(User $user, User $target): bool
    {
        if ($user->id === $target->id) {
            return false;
        }

        return in_array($target->role, $user->role->assignableRoles(), true);
    }

    /**
     * Hedefe BELIRLI bir rol atama.
     *
     * Iki tarafli kontrol: aktor hem hedefin SIMDIKI rolunu hem de
     * verecegi YENI rolu atayabilmeli. Tek tarafli olsaydi bir yonetici,
     * moderatoru yonetici yapip kendi seviyesine cikarabilirdi.
     */
    public function assignRole(User $user, User $target, UserRole $role): bool
    {
        return $this->manage($user, $target)
            && in_array($role, $user->role->assignableRoles(), true);
    }

    /** Hesabi askiya alma / geri acma. */
    public function suspend(User $user, User $target): bool
    {
        return $user->hasAbility(Ability::SuspendAccount)
            && $this->manage($user, $target);
    }
}
