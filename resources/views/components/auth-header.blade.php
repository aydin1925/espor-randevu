{{--
    Auth ekranlarinin basligi. Sola yapisik: ortali kisa form hazir
    sablon gorunumunun en belirgin isaretiydi, ustelik goz formun
    alanlarini sol kenardan tariyor.
--}}
@props([
    'title',
    'description' => null,
])

<div>
    <h1 class="au__t">{{ $title }}</h1>

    @if (filled($description))
        <p class="au__s">{{ $description }}</p>
    @endif
</div>
