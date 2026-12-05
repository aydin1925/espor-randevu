<?php

namespace App\Livewire\Admin\Users;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\ActivityLogger;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Kullanıcılar')]
class Index extends Component
{
    use AuthorizesRequests, WithPagination;

    /** 'staff' = ekip, 'student' = ogrenciler. */
    public string $scope = 'staff';

    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatedScope(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Rol degistirme.
     *
     * Yetki kontrolu UserPolicy::assignRole'de: aktor hem hedefin
     * SIMDIKI rolunu hem verecegi YENI rolu atayabilmeli. Burada tekrar
     * edilmiyor, cunku ayni kural iki yerde yazilirsa biri degisip
     * digeri kalabilir.
     */
    public function changeRole(int $userId, string $role, ActivityLogger $logger): void
    {
        $target = User::findOrFail($userId);
        $newRole = UserRole::tryFrom($role);

        if (! $newRole) {
            return;
        }

        $this->authorize('assignRole', [$target, $newRole]);

        if ($target->role === $newRole) {
            return;
        }

        $oldRole = $target->role;
        $target->update(['role' => $newRole]);

        $logger->log(
            action: 'user.role_changed',
            subject: $target,
            description: "{$target->name}: {$oldRole->label()} → {$newRole->label()}",
            meta: ['from' => $oldRole->value, 'to' => $newRole->value],
        );

        Flux::toast(
            text: "{$target->name} artık {$newRole->label()}.",
            variant: 'success',
        );
    }

    /** Hesabi askiya alir veya geri acar. */
    public function toggleSuspend(int $userId, ActivityLogger $logger): void
    {
        $target = User::findOrFail($userId);

        $this->authorize('suspend', $target);

        $target->update(['is_active' => ! $target->is_active]);

        $logger->log(
            action: $target->is_active ? 'user.reactivated' : 'user.suspended',
            subject: $target,
            description: $target->name.($target->is_active ? ' hesabı geri açıldı' : ' hesabı askıya alındı'),
        );

        Flux::toast(
            text: $target->is_active
                ? "{$target->name} hesabı geri açıldı."
                : "{$target->name} hesabı askıya alındı.",
            variant: $target->is_active ? 'success' : 'warning',
        );
    }

    /** @return LengthAwarePaginator<int, User> */
    private function users(): LengthAwarePaginator
    {
        $staffRoles = [UserRole::SuperAdmin, UserRole::Admin, UserRole::Moderator];

        return User::query()
            ->when(
                $this->scope === 'student',
                fn ($query) => $query->where('role', UserRole::Student),
                fn ($query) => $query->whereIn('role', $staffRoles),
            )
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';

                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('student_no', 'like', $term));
            })
            /*
             * Rol sirasi: once super admin, sonra yonetici, moderator,
             * ogrenci. MySQL'in FIELD() fonksiyonu yerine CASE
             * kullaniliyor - testler sqlite uzerinde kosuyor ve FIELD
             * orada yok.
             */
            ->orderByRaw("CASE role
                WHEN 'superadmin' THEN 1
                WHEN 'admin' THEN 2
                WHEN 'moderator' THEN 3
                ELSE 4 END")
            ->orderBy('name')
            ->paginate(20);
    }

    public function render(): View
    {
        $this->authorize('viewAny', User::class);

        $actor = auth()->user();

        return view('livewire.admin.users.index', [
            'users' => $this->users(),
            'assignableRoles' => $actor->role->assignableRoles(),
            'canSuspend' => $actor->hasAbility(Ability::SuspendAccount),
            'staffCount' => User::whereIn('role', [UserRole::SuperAdmin, UserRole::Admin, UserRole::Moderator])->count(),
            'studentCount' => User::where('role', UserRole::Student)->count(),
            'suspendedCount' => User::where('is_active', false)->count(),
        ]);
    }
}
