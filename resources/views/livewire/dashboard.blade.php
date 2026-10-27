<div class="flex flex-col gap-6">

    <div>
        <flux:heading size="xl">Merhaba {{ auth()->user()->name }}</flux:heading>
        <flux:text class="mt-1">
            {{ $isStaff ? 'Merkezin bugünkü durumu.' : 'HRÜ Espor Merkezi randevu sistemi.' }}
        </flux:text>
    </div>

    <x-announcement-list :announcements="$announcements" />

    @if ($isStaff)

        <div class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('panel.reservations.index') }}" wire:navigate
               class="rounded-xl border border-zinc-200 p-5 transition hover:border-zinc-400 dark:border-zinc-700">
                <div class="text-sm text-zinc-500">Onay bekleyen</div>
                <div class="mt-1 text-3xl font-medium {{ $pendingCount > 0 ? 'text-amber-600 dark:text-amber-400' : '' }}">
                    {{ $pendingCount }}
                </div>
                <div class="mt-1 text-xs text-zinc-500">talep</div>
            </a>

            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="text-sm text-zinc-500">Bugün</div>
                <div class="mt-1 text-3xl font-medium">{{ $todayCount }}</div>
                <div class="mt-1 text-xs text-zinc-500">randevu</div>
            </div>

            <a href="{{ route('panel.devices.index') }}" wire:navigate
               class="rounded-xl border border-zinc-200 p-5 transition hover:border-zinc-400 dark:border-zinc-700">
                <div class="text-sm text-zinc-500">Kullanım dışı cihaz</div>
                <div class="mt-1 text-3xl font-medium {{ $unavailableDevices->isNotEmpty() ? 'text-red-600 dark:text-red-400' : '' }}">
                    {{ $unavailableDevices->count() }}
                </div>
                <div class="mt-1 text-xs text-zinc-500">
                    {{ $unavailableDevices->isNotEmpty() ? $unavailableDevices->pluck('code')->implode(', ') : 'hepsi aktif' }}
                </div>
            </a>
        </div>

        @if ($pendingCount > 0)
            <flux:callout variant="warning" icon="clock"
                heading="{{ $pendingCount }} talep onay bekliyor.">
                <flux:button :href="route('panel.reservations.index')" variant="primary" size="sm" wire:navigate>
                    Taleplere git
                </flux:button>
            </flux:callout>
        @endif

    @else

        @unless ($profileComplete)
            <flux:callout variant="warning" icon="exclamation-triangle"
                heading="Randevu alabilmek için profilini tamamlaman gerekiyor.">
                <flux:button :href="route('profile.complete')" variant="primary" size="sm" wire:navigate>
                    Profili tamamla
                </flux:button>
            </flux:callout>
        @endunless

        @if ($nextReservation)
            <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div class="text-sm text-zinc-500">Yaklaşan randevun</div>

                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <span class="text-xl font-medium">
                        {{ $nextReservation->starts_at->format('d.m.Y H:i') }} – {{ $nextReservation->ends_at->format('H:i') }}
                    </span>

                    <flux:badge size="sm" :color="$nextReservation->status === \App\Enums\ReservationStatus::Approved ? 'green' : 'amber'">
                        {{ $nextReservation->status->label() }}
                    </flux:badge>
                </div>

                <div class="mt-1 text-sm text-zinc-500">
                    {{ $nextReservation->device_count }} × {{ $nextReservation->device_type->label() }}
                    · {{ $nextReservation->person_count }} kişi
                    @if ($nextReservation->slots->isNotEmpty())
                        · {{ $nextReservation->slots->pluck('device.code')->unique()->sort()->implode(', ') }}
                    @endif
                </div>

                <flux:button :href="route('reservations.index')" variant="ghost" size="sm" class="mt-4" wire:navigate>
                    Randevularım
                </flux:button>
            </div>
        @elseif ($profileComplete)
            <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
                <flux:text>Yaklaşan randevun yok.</flux:text>
                <flux:button :href="route('reservations.create')" variant="primary" size="sm" class="mt-4" wire:navigate>
                    Randevu al
                </flux:button>
            </div>
        @endif

    @endif
</div>
