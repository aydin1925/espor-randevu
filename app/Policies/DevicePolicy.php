<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function view(User $user, Device $device): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Device $device): bool
    {
        return $user->isStaff();
    }

    /** Cihazi envanterden cikarmak kalici bir karar, sadece superadmin. */
    public function delete(User $user, Device $device): bool
    {
        return $user->isSuperAdmin();
    }
}
