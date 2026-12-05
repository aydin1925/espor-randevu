<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Galeri</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            HRÜ Espor Merkezi'nden kareler.
        </p>
    </div>

    @if ($photos->isNotEmpty())
        <div class="shots">
            @foreach ($photos as $photo)
                <figure class="shot" wire:key="photo-{{ $photo->id }}">
                    <img src="{{ $photo->url() }}"
                         alt="{{ $photo->caption ?? 'Merkez fotoğrafı' }}"
                         loading="lazy">

                    @if ($photo->caption)
                        <figcaption>{{ $photo->caption }}</figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    @else
        <div class="empty">
            <flux:icon.photo />
            <b>Henüz fotoğraf eklenmemiş</b>
            Merkezden kareler yakında burada olacak.
        </div>
    @endif
</div>
