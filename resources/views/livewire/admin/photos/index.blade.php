<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Galeri</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Merkezin fotoğrafları. Yüklenen görseller yeniden kodlanır; konum
            bilgisi gibi gömülü veriler silinir.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    <form wire:submit="save" class="panel max-w-2xl">
        <div class="panel__head">
            <h2 class="panel__title">Yeni fotoğraf</h2>
            <span class="panel__note">En fazla 5 MB · JPG, PNG veya WEBP</span>
        </div>

        <div class="fieldrow">
            <flux:input type="file" wire:model="upload" label="Görsel" accept="image/jpeg,image/png,image/webp" />

            <div wire:loading wire:target="upload" class="panel__state">Yükleniyor...</div>

            {{-- Onizleme yalnizca GERCEKTEN gorsel olan dosyalar icin.
                 Bu kontrol olmadan kullanici yanlislikla PDF secerse
                 temporaryUrl() istisna firlatir ve ekran dogrulama bile
                 calismadan kirilir. --}}
            @if ($upload && str_starts_with((string) $upload->getMimeType(), 'image/'))
                <img src="{{ $upload->temporaryUrl() }}" alt="Önizleme"
                     class="max-h-48 w-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            @endif

            <flux:input wire:model="caption" label="Açıklama (isteğe bağlı)" placeholder="Turnuva alanı" />
        </div>

        <div class="panel__foot">
            <span class="panel__state">Fotoğraflar yüklendiği sırayla görünür, sırayı sonra değiştirebilirsin.</span>
            <button type="submit" class="go">Yükle</button>
        </div>
    </form>

    @if ($photos->isNotEmpty())
        <div class="shots">
            @foreach ($photos as $photo)
                <figure @class(['shot', 'shot--off' => ! $photo->is_active]) wire:key="photo-{{ $photo->id }}">
                    <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?? 'Merkez fotoğrafı' }}">

                    <div class="shot__b">
                        <div class="shot__cap">
                            <span>{{ $photo->caption ?? '—' }}</span>

                            <span class="status status--{{ $photo->is_active ? 'ok' : 'done' }}">
                                <i></i> {{ $photo->is_active ? 'Yayında' : 'Gizli' }}
                            </span>
                        </div>

                        <div class="shot__act">
                            <button type="button" class="iconbtn" wire:click="move({{ $photo->id }}, -1)"
                                    aria-label="{{ $photo->caption ?? 'Fotoğrafı' }} yukarı taşı">
                                <flux:icon.arrow-up />
                            </button>

                            <button type="button" class="iconbtn" wire:click="move({{ $photo->id }}, 1)"
                                    aria-label="{{ $photo->caption ?? 'Fotoğrafı' }} aşağı taşı">
                                <flux:icon.arrow-down />
                            </button>

                            <span class="spacer"></span>

                            <button type="button" class="btn-quiet" wire:click="toggle({{ $photo->id }})">
                                {{ $photo->is_active ? 'Gizle' : 'Yayınla' }}
                            </button>

                            <button type="button" class="btn-no" wire:click="delete({{ $photo->id }})"
                                    wire:confirm="Bu fotoğraf kalıcı olarak silinecek. Emin misin?">
                                Sil
                            </button>
                        </div>
                    </div>
                </figure>
            @endforeach
        </div>
    @else
        <div class="empty">
            <flux:icon.photo />
            <b>Henüz fotoğraf yüklenmemiş</b>
            Yüklediklerin öğrencilerin gördüğü galeri sayfasında görünür.
        </div>
    @endif
</div>
