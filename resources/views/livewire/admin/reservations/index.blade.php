@php
    use App\Enums\ReservationStatus;
@endphp

<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Randevular</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Bekleyen talepleri karara bağla. Her işlem loga yazılır.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    <div class="stats">
        <div class="stat stat--accent">
            <div class="stat__k">Bekleyen talep</div>
            <div class="stat__v">{{ $pendingCount }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Bugün onaylı</div>
            <div class="stat__v">{{ $todayCount }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Kapalı cihaz</div>
            <div class="stat__v">{{ $offlineDevices }}</div>
        </div>
    </div>

    <div class="chips" role="group" aria-label="Talepleri filtrele">
        @foreach ([['pending', 'Bekleyenler', $pendingCount], ['all', 'Tümü', $allCount]] as [$value, $label, $count])
            <button
                type="button"
                class="chip"
                wire:click="$set('filter', '{{ $value }}')"
                aria-pressed="{{ $filter === $value ? 'true' : 'false' }}"
            >
                {{ $label }} <b>{{ $count }}</b>
            </button>
        @endforeach
    </div>

    <div class="reqs">
        @forelse ($reservations as $reservation)
            @php
                $status = $reservation->status;
                $isOpen = $status === ReservationStatus::Pending;
                $tone = match ($status) {
                    ReservationStatus::Pending => 'pending',
                    ReservationStatus::Approved => 'ok',
                    ReservationStatus::Rejected, ReservationStatus::NoShow => 'no',
                    default => 'done',
                };
                $owner = collect([
                    $reservation->user?->department,
                    $reservation->user?->student_no,
                    $reservation->user?->email,
                ])->filter()->implode(' · ');
            @endphp

            <article @class(['req', 'req--open' => $isOpen]) wire:key="rez-{{ $reservation->id }}">
                <div class="req__top">
                    <div class="req__who">
                        <div class="req__name">
                            {{ $reservation->user?->name ?? '—' }}
                            <span class="req__id">#{{ $reservation->id }}</span>
                        </div>
                        <div class="req__dept">{{ $owner }}</div>
                    </div>

                    <div class="req__act">
                        <span class="status status--{{ $tone }}"><i></i> {{ $status->label() }}</span>

                        @if ($isOpen)
                            <button type="button" class="btn-ok" wire:click="approve({{ $reservation->id }})">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                Onayla
                            </button>
                            <button type="button" class="btn-no" wire:click="startReject({{ $reservation->id }})">
                                Reddet
                            </button>
                        @endif
                    </div>
                </div>

                <div class="req__when">
                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                        {{ $reservation->starts_at->translatedFormat('d F') }} ·
                        <b>{{ $reservation->starts_at->format('H.i') }}–{{ $reservation->ends_at->format('H.i') }}</b>
                    </span>

                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        {{ $reservation->hourCount() }} saat
                    </span>

                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="2.5" y="4" width="19" height="12.5" rx="2"/><path d="M8.5 20.5h7"/></svg>
                        {{ $reservation->device_count }} {{ $reservation->device_type->label() }}
                        @if ($reservation->slots->isNotEmpty())
                            <span class="tabular-nums text-zinc-400">
                                ({{ $reservation->slots->pluck('device.code')->unique()->sort()->implode(', ') }})
                            </span>
                        @endif
                    </span>

                    <span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/></svg>
                        {{ $reservation->person_count }} kişi
                    </span>

                    <span class="text-zinc-400">Talep: {{ $reservation->created_at->format('d.m.Y H:i') }}</span>
                </div>

                @if ($reservation->people->isNotEmpty())
                    <div class="note">
                        <b>Yanındakiler</b>
                        <ul class="mt-1 grid gap-0.5">
                            @foreach ($reservation->people as $person)
                                @php
                                    $detail = collect([$person->department, $person->student_no, $person->phone])
                                        ->filter()->implode(' · ');
                                @endphp
                                <li>
                                    {{ $person->fullName() }}@if ($detail) <span class="opacity-75">· {{ $detail }}</span>@endif
                                    @if ($person->is_external)
                                        <flux:badge size="sm" color="zinc">misafir</flux:badge>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($reservation->student_note)
                    <div class="note">
                        <b>Öğrencinin notu:</b> {{ $reservation->student_note }}
                    </div>
                @endif

                @if ($reservation->reject_reason)
                    <div class="note note--warn">
                        <b>Ret gerekçesi:</b> {{ $reservation->reject_reason }}
                        @if ($reservation->decidedBy)
                            — {{ $reservation->decidedBy->name }}
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                <b>{{ $filter === 'pending' ? 'Bekleyen talep yok' : 'Gösterilecek randevu yok' }}</b>
                <span>
                    {{ $filter === 'pending'
                        ? 'Her şey karara bağlanmış. Geçmişe bakmak için Tümü sekmesine geç.'
                        : 'Henüz hiç randevu talebi gelmemiş.' }}
                </span>
            </div>
        @endforelse
    </div>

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
