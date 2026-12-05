<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Geri bildirimler</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Öğrencilerin randevu sonrası bıraktığı değerlendirmeler. Onaylananlar
            tanıtım sayfasında gösterilecek.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    <div class="stats">
        <div @class(['stat', 'stat--accent' => $pendingCount > 0])>
            <div class="stat__k">Karar bekleyen</div>
            <div class="stat__v">{{ $pendingCount }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Onaylanan</div>
            <div class="stat__v">{{ $approvedCount }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Ortalama puan</div>
            <div class="stat__v">
                @if ($approvedCount > 0)
                    {{ $average }} / 5
                @else
                    —
                @endif
            </div>
        </div>
    </div>

    {{-- Acilir liste yerine cip: randevular ekraninda da boyle ve
         hangi kutuda kac kayit oldugu tiklamadan goruluyor. --}}
    <div class="chips" role="group" aria-label="Geri bildirimleri filtrele">
        @foreach ([
            ['pending', 'Bekleyenler', $pendingCount],
            ['approved', 'Onaylananlar', $approvedCount],
            ['hidden', 'Gizlenenler', $hiddenCount],
            ['all', 'Tümü', $allCount],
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

    @if ($feedbacks->isNotEmpty())
        <div class="panel">
            @foreach ($feedbacks as $feedback)
                @php
                    $tone = match ($feedback->status) {
                        'approved' => 'ok',
                        'hidden' => 'done',
                        default => 'pending',
                    };
                @endphp

                <div class="fb" wire:key="fb-{{ $feedback->id }}">
                    <div class="fb__top">
                        {{-- Puan hem pim hem sayi: pim bakisi hizlandiriyor,
                             sayi kesin degeri veriyor. --}}
                        <span class="rate" aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                <i @class(['on' => $i <= $feedback->rating])></i>
                            @endfor
                        </span>

                        <span class="fb__score">{{ $feedback->rating }}/5</span>

                        <span class="status status--{{ $tone }}"><i></i> {{ $feedback->statusLabel() }}</span>

                        @if ($feedback->is_anonymous)
                            <span class="tag">anonim</span>
                        @endif

                        <div class="fb__act">
                            @if ($feedback->status !== 'approved')
                                <button type="button" class="btn-ok"
                                        wire:click="moderate({{ $feedback->id }}, 'approved')">
                                    Onayla
                                </button>
                            @endif

                            @if ($feedback->status !== 'hidden')
                                <button type="button" class="btn-quiet"
                                        wire:click="moderate({{ $feedback->id }}, 'hidden')">
                                    Gizle
                                </button>
                            @endif
                        </div>
                    </div>

                    <div class="fb__who">
                        {{ $feedback->authorName() }}
                        · {{ $feedback->created_at->format('d.m.Y H:i') }}
                        @if ($feedback->reservation)
                            · randevu #{{ $feedback->reservation_id }}
                        @endif
                        @if ($feedback->is_anonymous)
                            · kim yazdığı sistemde kayıtlı değil
                        @endif
                    </div>

                    @if ($feedback->comment)
                        <p class="fb__text">{{ $feedback->comment }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="empty">
            <flux:icon.chat-bubble-left-right />
            <b>Gösterilecek geri bildirim yok</b>
            Seçtiğin filtrede kayıt bulunmuyor.
        </div>
    @endif

    @if ($feedbacks->hasPages())
        <flux:pagination :paginator="$feedbacks" />
    @endif
</div>
