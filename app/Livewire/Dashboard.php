<?php

namespace App\Livewire;

use App\Enums\DeviceStatus;
use App\Enums\ReservationStatus;
use App\Models\Announcement;
use App\Models\Device;
use App\Models\Reservation;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Role gore degisen ana sayfa.
 *
 * Tek bir bilesen, iki farkli gorunum: ogrenci kendi durumunu, yonetici
 * merkezin durumunu gorur. Iki ayri rota yapmak yerine tek rota tutmak,
 * "giris yapinca nereye gidilecek" sorusunu da tek yerde biraktiriyor.
 */
#[Title('Ana sayfa')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = Auth::user();

        $announcements = Announcement::active()->latest()->get();

        if ($user->isStaff()) {
            return view('livewire.dashboard', [
                'announcements' => $announcements,
                'isStaff' => true,
                'pendingCount' => Reservation::pending()->count(),
                'todayCount' => Reservation::query()
                    ->whereIn('status', [ReservationStatus::Approved, ReservationStatus::Completed])
                    ->whereDate('starts_at', today())
                    ->count(),
                'unavailableDevices' => Device::query()
                    ->where('status', '!=', DeviceStatus::Active)
                    ->orderBy('sort_order')
                    ->get(),
            ]);
        }

        return view('livewire.dashboard', [
            'announcements' => $announcements,
            'isStaff' => false,
            'profileComplete' => $user->hasCompleteProfile(),
            'nextReservation' => Reservation::query()
                ->where('user_id', $user->id)
                ->whereIn('status', [ReservationStatus::Pending, ReservationStatus::Approved])
                ->where('ends_at', '>=', now())
                ->with('slots.device')
                ->orderBy('starts_at')
                ->first(),
        ]);
    }
}
