{{--
    "Sifirlama baglantisi gonderildi" gibi oturum mesajlari.
    Yesil: olumlu bir sey oldu, kullanicinin yapacagi bir sey yok.
--}}
@props([
    'status',
])

@if (filled($status))
    <div {{ $attributes->merge(['class' => 'au__note au__note--ok']) }}>
        {{ $status }}
    </div>
@endif
