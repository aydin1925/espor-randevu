<div class="flex flex-col gap-6">

    <div>
        <flux:heading size="xl">Galeri</flux:heading>
        <flux:text class="mt-1">
            Merkezin fotoğrafları. Yüklenen görseller yeniden kodlanır; konum
            bilgisi gibi gömülü veriler silinir.
        </flux:text>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    <form wire:submit="save" class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Yeni fotoğraf</flux:heading>

        <flux:input type="file" wire:model="upload" label="Görsel" accept="image/jpeg,image/png,image/webp" />

        <div wire:loading wire:target="upload" class="text-sm text-zinc-500">Yükleniyor...</div>

        {{-- Onizleme yalnizca GERCEKTEN gorsel olan dosyalar icin.
             Bu kontrol olmadan kullanici yanlislikla PDF secerse
             temporaryUrl() istisna firlatir ve ekran dogrulama bile
             calismadan kirilir. --}}
        @if ($upload && str_starts_with((string) $upload->getMimeType(), 'image/'))
            <img src="{{ $upload->temporaryUrl() }}" alt="Önizleme"
                 class="max-h-48 w-auto rounded-lg border border-zinc-200 dark:border-zinc-700">
        @endif

        <flux:input wire:model="caption" label="Açıklama (isteğe bağlı)" placeholder="Turnuva alanı" />

        <flux:text class="-mt-2 text-sm">En fazla 5 MB. JPG, PNG veya WEBP.</flux:text>

        <div>
            <flux:button type="submit" variant="primary" size="sm">Yükle</flux:button>
        </div>
    </form>

    @if ($photos->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($photos as $photo)
                <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?? 'Merkez fotoğrafı' }}"
                         class="aspect-video w-full object-cover {{ $photo->is_active ? '' : 'opacity-40' }}">

                    <div class="flex flex-col gap-2 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm">{{ $photo->caption ?? '—' }}</span>

                            <flux:badge size="sm" :color="$photo->is_active ? 'green' : 'zinc'">
                                {{ $photo->is_active ? 'Yayında' : 'Gizli' }}
                            </flux:badge>
                        </div>

                        <div class="flex flex-wrap gap-1">
                            <flux:button size="xs" variant="ghost" wire:click="move({{ $photo->id }}, -1)"
                                         aria-label="Yukarı taşı" icon="arrow-up" />

                            <flux:button size="xs" variant="ghost" wire:click="move({{ $photo->id }}, 1)"
                                         aria-label="Aşağı taşı" icon="arrow-down" />

                            <flux:spacer />

                            <flux:button size="xs" variant="ghost" wire:click="toggle({{ $photo->id }})">
                                {{ $photo->is_active ? 'Gizle' : 'Yayınla' }}
                            </flux:button>

                            <flux:button size="xs" variant="ghost" wire:click="delete({{ $photo->id }})"
                                         wire:confirm="Bu fotoğraf kalıcı olarak silinecek. Emin misin?">
                                Sil
                            </flux:button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
            <flux:text>Henüz fotoğraf yüklenmemiş.</flux:text>
        </div>
    @endif
</div>
