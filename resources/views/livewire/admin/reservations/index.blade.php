<div class="flex flex-col gap-6">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Randevular</flux:heading>
            <flux:text class="mt-1">
                @if ($pendingCount > 0)
                    {{ $pendingCount }} talep onay bekliyor.
                @else
                    Bekleyen talep yok.
                @endif
            </flux:text>
        </div>

        <flux:select wire:model.live="filter" class="max-w-48">
            <flux:select.option value="pending">Bekleyenler</flux:select.option>
            <flux:select.option value="all">Tümü</flux:select.option>
        </flux:select>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    @forelse ($reservations as $reservation)
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">

            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm text-zinc-500">#{{ $reservation->id }}</span>
                        <flux:badge size="sm" :color="match ($reservation->status) {
                            \App\Enums\ReservationStatus::Pending => 'amber',
                            \App\Enums\ReservationStatus::Approved => 'green',
                            \App\Enums\ReservationStatus::Rejected => 'red',
                            default => 'zinc',
                        }">{{ $reservation->status->label() }}</flux:badge>
                    </div>

                    <div class="mt-1 text-base font-medium">
                        {{ $reservation->starts_at->format('d.m.Y H:i') }} – {{ $reservation->ends_at->format('H:i') }}
                        <span class="text-sm font-normal text-zinc-500">
                            · {{ $reservation->hourCount() }} saat
                        </span>
                    </div>

                    <div class="mt-1 text-sm text-zinc-500">
                        {{ $reservation->user?->name ?? '—' }} · {{ $reservation->user?->email }}
                        @if ($reservation->user?->department)
                            · {{ $reservation->user->department }}
                        @endif
                    </div>
                </div>

                @if ($reservation->status === \App\Enums\ReservationStatus::Pending)
                    <div class="flex gap-2">
                        <flux:button size="sm" variant="primary" wire:click="approve({{ $reservation->id }})">
                            Onayla
                        </flux:button>
                        <flux:button size="sm" variant="ghost" wire:click="startReject({{ $reservation->id }})">
                            Reddet
                        </flux:button>
                    </div>
                @endif
            </div>

            <div class="mt-3 grid gap-3 border-t border-zinc-200 pt-3 text-sm sm:grid-cols-3 dark:border-zinc-700">
                <div>
                    <div class="text-zinc-500">Cihaz</div>
                    <div class="mt-0.5">
                        {{ $reservation->device_count }} × {{ $reservation->device_type->label() }}
                        @if ($reservation->slots->isNotEmpty())
                            <span class="text-zinc-500">
                                ({{ $reservation->slots->pluck('device.code')->unique()->sort()->implode(', ') }})
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="text-zinc-500">Kişi</div>
                    <div class="mt-0.5">{{ $reservation->person_count }} kişi</div>
                </div>

                <div>
                    <div class="text-zinc-500">Talep zamanı</div>
                    <div class="mt-0.5">{{ $reservation->created_at->format('d.m.Y H:i') }}</div>
                </div>
            </div>

            @if ($reservation->people->isNotEmpty())
                <div class="mt-3 border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <div class="text-sm text-zinc-500">Yanındakiler</div>
                    <ul class="mt-1 space-y-0.5 text-sm">
                        @foreach ($reservation->people as $person)
                            <li>
                                {{ $person->fullName() }}
                                @if ($person->department)
                                    <span class="text-zinc-500">· {{ $person->department }}</span>
                                @endif
                                @if ($person->phone)
                                    <span class="text-zinc-500">· {{ $person->phone }}</span>
                                @endif
                                @if ($person->is_external)
                                    <flux:badge size="sm" color="zinc">misafir</flux:badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($reservation->student_note)
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                    <span class="text-zinc-500">Not:</span> {{ $reservation->student_note }}
                </div>
            @endif

            @if ($reservation->reject_reason)
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                    <span class="text-zinc-500">Ret gerekçesi:</span> {{ $reservation->reject_reason }}
                    @if ($reservation->decidedBy)
                        <span class="text-zinc-500">— {{ $reservation->decidedBy->name }}</span>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <flux:text class="py-10 text-center">Gösterilecek randevu yok.</flux:text>
    @endforelse

    @if ($reservations->hasPages())
        <flux:pagination :paginator="$reservations" />
    @endif

    <flux:modal name="reject-reservation" class="md:w-96">
        <form wire:submit="reject" class="space-y-6">
            <div>
                <flux:heading size="lg">Talebi reddet</flux:heading>
                <flux:text class="mt-2">{{ $rejectingLabel }}</flux:text>
            </div>

            <flux:textarea
                wire:model="rejectReason"
                label="Ret gerekçesi"
                placeholder="Öğrenciye gösterilecek ve kayda geçecek"
                rows="3"
            />

            <flux:text class="-mt-3 text-sm">
                Gerekçe zorunlu. Reddedilen saatler anında serbest kalır.
            </flux:text>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="danger">Reddet</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
