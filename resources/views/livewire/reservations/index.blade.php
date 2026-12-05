@php
    use App\Enums\ReservationStatus;
@endphp

<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Randevularım</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Bekleyen taleplerini ve geçmişini buradan izle.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- Filtreler. Acilir liste yerine cip: secenekler az ve hepsi
         bir bakista gorunuyor, ayrica sayilar yanlarinda duruyor. --}}
    <div class="chips" role="group" aria-label="Randevuları filtrele">
        @foreach ([
            ['upcoming', 'Yaklaşanlar', $counts['upcoming']],
            ['past', 'Geçmiş', $counts['past']],
            ['all', 'Tümü', $counts['all']],
        ] as [$value, $label, $count])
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

    <div class="cards">
        @forelse ($reservations as $reservation)
            @php
                $status = $reservation->status;
                $tone = match ($status) {
                    ReservationStatus::Pending => 'pending',
                    ReservationStatus::Approved => 'ok',
                    ReservationStatus::Rejected, ReservationStatus::NoShow => 'no',
                    default => 'done',
                };
                $canCancel = $cancellable[$reservation->id] ?? false;
            @endphp

            <article class="rcard" wire:key="rez-{{ $reservation->id }}">
                <div class="rcard__top">
                    <div @class(['datechip', 'datechip--done' => $status->isFinal()])>
                        <span class="datechip__d">{{ $reservation->starts_at->format('d') }}</span>
                        <span class="datechip__m">{{ $reservation->starts_at->translatedFormat('M') }}</span>
                    </div>

                    <div class="rcard__body">
                        <div class="rcard__time">
                            {{ $reservation->starts_at->format('H.i') }} – {{ $reservation->ends_at->format('H.i') }}
                            <span class="rcard__id">#{{ $reservation->id }}</span>
                        </div>

                        <div class="rcard__meta">
                            <span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="2.5" y="4" width="19" height="12.5" rx="2"/><path d="M8.5 20.5h7"/></svg>
                                {{ $reservation->device_count }} {{ $reservation->device_type->label() }}
                            </span>

                            <span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/></svg>
                                {{ $reservation->person_count }} kişi
                            </span>

                            <span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                {{ $reservation->hourCount() }} saat
                            </span>

                            @if ($reservation->slots->isNotEmpty())
                                <span class="tabular-nums">
                                    {{ $reservation->slots->pluck('device.code')->unique()->sort()->implode(', ') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="rcard__side">
                        <span class="status status--{{ $tone }}"><i></i> {{ $status->label() }}</span>

                        <span class="ms-auto flex gap-2">
                            @if ($reservation->canBeRated())
                                <button type="button" class="btn-quiet" wire:click="startRating({{ $reservation->id }})">
                                    Değerlendir
                                </button>
                            @endif

                            @if ($canCancel)
                                <button
                                    type="button"
                                    class="btn-quiet"
                                    wire:click="cancel({{ $reservation->id }})"
                                    wire:confirm="Bu randevuyu iptal etmek istediğine emin misin?"
                                >
                                    İptal et
                                </button>
                            @endif
                        </span>
                    </div>
                </div>

                {{-- Aciklama satirlari. Ret gerekcesi gizlenmiyor: ogrencinin
                     en cok merak ettigi sey o. --}}
                @if ($reservation->reject_reason)
                    <div class="note note--warn">
                        <b>Ret gerekçesi:</b> {{ $reservation->reject_reason }}
                    </div>
                @endif

                @if ($status === ReservationStatus::Pending)
                    <div class="note">
                        Yönetici onayı bekleniyor.
                        @if ($reservation->expires_at)
                            Karara bağlanmazsa <b>{{ $reservation->expires_at->format('d.m.Y H:i') }}</b>
                            itibarıyla kendiliğinden düşecek.
                        @endif
                    </div>
                @endif

                @if ($reservation->people->isNotEmpty())
                    <div class="note">
                        <b>Yanındakiler:</b>
                        {{ $reservation->people->map(fn ($person) => $person->fullName())->implode(', ') }}
                    </div>
                @endif

                @if (! $canCancel && $status === ReservationStatus::Approved)
                    <div class="note">
                        Randevuya {{ $deadlineHours }} saatten az kaldığı için iptal edilemiyor.
                        Gelemeyeceksen merkezle iletişime geç.
                    </div>
                @endif
            </article>
        @empty
            <div class="empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                <b>{{ $filter === 'past' ? 'Geçmiş randevun yok' : 'Burada henüz bir randevu yok' }}</b>
                <span>Cihazını seç, saatini işaretle, talebini gönder.</span>
                <a class="btn-primary mt-2 inline-block" href="{{ route('reservations.create') }}" wire:navigate>
                    Randevu al
                </a>
            </div>
        @endforelse
    </div>

    @if ($reservations->hasPages())
        <flux:pagination :paginator="$reservations" />
    @endif

    <flux:modal name="rate-reservation" class="md:w-[30rem]">
        <form wire:submit="submitRating" class="space-y-5">
            <div>
                <flux:heading size="lg">Değerlendir</flux:heading>
                <flux:text class="mt-2">
                    Merkezi kullanma deneyimin nasıldı? Yazdıkların yöneticiler
                    tarafından okunur ve aylık raporlara girer.
                </flux:text>
            </div>

            <flux:select wire:model="rating" label="Puan">
                <flux:select.option value="5">5 — Çok iyi</flux:select.option>
                <flux:select.option value="4">4 — İyi</flux:select.option>
                <flux:select.option value="3">3 — Orta</flux:select.option>
                <flux:select.option value="2">2 — Kötü</flux:select.option>
                <flux:select.option value="1">1 — Çok kötü</flux:select.option>
            </flux:select>

            <flux:textarea wire:model="comment" label="Yorumun (isteğe bağlı)" rows="4"
                placeholder="Eklemek istediğin bir şey varsa yaz" />

            <div>
                <flux:checkbox wire:model="isAnonymous" label="Anonim gönder" />

                <flux:text class="mt-2 text-sm">
                    İşaretlersen değerlendirmen hiçbir şekilde seninle
                    ilişkilendirilmez: ne adın ne randevu bilgin kaydedilir.
                    Yöneticiler kimin yazdığını göremez.
                </flux:text>
            </div>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Gönder</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
