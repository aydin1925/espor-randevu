<?php

namespace App\Policies;

use App\Enums\Ability;
use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    /** Cihaz ekranini gormek: tum personel. */
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Device $device): bool
    {
        return $user->isStaff();
    }

    /** Envantere cihaz eklemek para harcanan bir karar: yonetici ve ustu. */
    public function create(User $user): bool
    {
        return $user->hasAbility(Ability::CreateDevice);
    }

    /** Arizali/bakimda isaretlemek vardiya isi: moderator de yapar. */
    public function update(User $user, Device $device): bool
    {
        return $user->hasAbility(Ability::UpdateDeviceStatus);
    }

    /** Cihazi envanterden cikarmak kalici bir karar, sadece superadmin. */
    public function delete(User $user, Device $device): bool
    {
        return $user->hasAbility(Ability::DeleteDevice);
    }
}
