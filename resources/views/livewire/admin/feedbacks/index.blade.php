<div class="flex flex-col gap-6">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Geri bildirimler</flux:heading>
            <flux:text class="mt-1">
                @if ($approvedCount > 0)
                    Onaylanan {{ $approvedCount }} değerlendirmenin ortalaması: {{ $average }} / 5
                @else
                    Henüz onaylanmış değerlendirme yok.
                @endif
            </flux:text>
        </div>

        <flux:select wire:model.live="filter" class="max-w-52">
            <flux:select.option value="pending">Bekleyenler ({{ $pendingCount }})</flux:select.option>
            <flux:select.option value="approved">Onaylananlar</flux:select.option>
            <flux:select.option value="hidden">Gizlenenler</flux:select.option>
            <flux:select.option value="all">Tümü</flux:select.option>
        </flux:select>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @forelse ($feedbacks as $feedback)
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-medium">{{ $feedback->rating }}/5</span>

                        <flux:badge size="sm" :color="match ($feedback->status) {
                            'approved' => 'green',
                            'hidden' => 'zinc',
                            default => 'amber',
                        }">{{ $feedback->statusLabel() }}</flux:badge>

                        @if ($feedback->is_anonymous)
                            <flux:badge size="sm" color="zinc">anonim</flux:badge>
                        @endif
                    </div>

                    <div class="mt-1 text-sm text-zinc-500">
                        {{ $feedback->authorName() }}
                        · {{ $feedback->created_at->format('d.m.Y H:i') }}
                        @if ($feedback->reservation)
                            · randevu #{{ $feedback->reservation_id }}
                        @endif
                    </div>
                </div>

                @if ($feedback->status !== 'approved' || $feedback->status === 'hidden')
                    <div class="flex gap-2">
                        @if ($feedback->status !== 'approved')
                            <flux:button size="sm" variant="primary"
                                         wire:click="moderate({{ $feedback->id }}, 'approved')">
                                Onayla
                            </flux:button>
                        @endif

                        @if ($feedback->status !== 'hidden')
                            <flux:button size="sm" variant="ghost"
                                         wire:click="moderate({{ $feedback->id }}, 'hidden')">
                                Gizle
                            </flux:button>
                        @endif
                    </div>
                @endif
            </div>

            @if ($feedback->comment)
                <p class="mt-3 border-t border-zinc-200 pt-3 text-sm whitespace-pre-line dark:border-zinc-700">
                    {{ $feedback->comment }}
                </p>
            @endif

            @if ($feedback->is_anonymous)
                <flux:text class="mt-3 text-xs">
                    Bu değerlendirme anonim gönderildi; kim yazdığı sistemde kayıtlı değil.
                </flux:text>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
            <flux:text>Gösterilecek geri bildirim yok.</flux:text>
        </div>
    @endforelse

    @if ($feedbacks->hasPages())
        <flux:pagination :paginator="$feedbacks" />
    @endif
</div>
