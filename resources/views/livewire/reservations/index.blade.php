<div class="flex flex-col gap-6">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Randevularım</flux:heading>
            <flux:text class="mt-1">Taleplerin ve durumları.</flux:text>
        </div>

        <flux:select wire:model.live="filter" class="max-w-48">
            <flux:select.option value="upcoming">Yaklaşanlar</flux:select.option>
            <flux:select.option value="past">Geçmiş</flux:select.option>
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
                        {{ $reservation->device_count }} × {{ $reservation->device_type->label() }}
                        · {{ $reservation->person_count }} kişi
                        @if ($reservation->slots->isNotEmpty())
                            · {{ $reservation->slots->pluck('device.code')->unique()->sort()->implode(', ') }}
                        @endif
                    </div>
                </div>

                <div class="flex gap-2">
                    @if ($reservation->canBeRated())
                        <flux:button size="sm" variant="primary" wire:click="startRating({{ $reservation->id }})">
                            Değerlendir
                        </flux:button>
                    @endif

                    @if ($cancellable[$reservation->id] ?? false)
                        <flux:button
                            size="sm"
                            variant="ghost"
                            wire:click="cancel({{ $reservation->id }})"
                            wire:confirm="Bu randevuyu iptal etmek istediğine emin misin?"
                        >
                            İptal et
                        </flux:button>
                    @endif
                </div>
            </div>

            @if ($reservation->status === \App\Enums\ReservationStatus::Pending)
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm text-zinc-500 dark:border-zinc-700">
                    Yönetici onayı bekleniyor.
                    @if ($reservation->expires_at)
                        Karara bağlanmazsa {{ $reservation->expires_at->format('d.m.Y H:i') }} itibarıyla düşecek.
                    @endif
                </div>
            @endif

            @if ($reservation->reject_reason)
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                    <span class="text-zinc-500">Ret gerekçesi:</span> {{ $reservation->reject_reason }}
                </div>
            @endif

            @if ($reservation->people->isNotEmpty())
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                    <span class="text-zinc-500">Yanındakiler:</span>
                    {{ $reservation->people->map(fn ($person) => $person->fullName())->implode(', ') }}
                </div>
            @endif

            @if (! ($cancellable[$reservation->id] ?? false) && $reservation->status === \App\Enums\ReservationStatus::Approved)
                <div class="mt-3 border-t border-zinc-200 pt-3 text-sm text-zinc-500 dark:border-zinc-700">
                    Randevuya {{ $deadlineHours }} saatten az kaldığı için iptal edilemiyor.
                    Gelemeyeceksen merkezle iletişime geç.
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
            <flux:text>Burada henüz bir randevu yok.</flux:text>
            <flux:button variant="primary" size="sm" class="mt-4" :href="route('reservations.create')" wire:navigate>
                Randevu al
            </flux:button>
        </div>
    @endforelse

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
