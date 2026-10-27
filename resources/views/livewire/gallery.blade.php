<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Galeri</flux:heading>
        <flux:text class="mt-1">HRÜ Espor Merkezi'nden kareler.</flux:text>
    </div>

    @if ($photos->isNotEmpty())
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($photos as $photo)
                <figure class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <img src="{{ $photo->url() }}"
                         alt="{{ $photo->caption ?? 'Merkez fotoğrafı' }}"
                         loading="lazy"
                         class="aspect-video w-full object-cover">

                    @if ($photo->caption)
                        <figcaption class="p-3 text-sm text-zinc-600 dark:text-zinc-300">
                            {{ $photo->caption }}
                        </figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
            <flux:text>Henüz fotoğraf eklenmemiş.</flux:text>
        </div>
    @endif
</div>
