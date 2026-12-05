{{--
    Merkezin iletisim bilgileri.

    Degerler panelden (Ayarlar) giriliyor, koda gomulu degil: telefon
    degisince kimsenin deploy almasi gerekmiyor.

    Bos birakilan alan HIC cizilmiyor. "Telefon: —" yazmak bilgi
    vermiyor, yalnizca satiri uzatiyor; ve henuz doldurulmamis bir
    alani ziyaretciye gostermenin kimseye faydasi yok.

    .esp sinifi burada renk degiskenlerini getirmek icin duruyor;
    bu partial panel disindaki sayfalarda da kullaniliyor.
--}}
@php
    $contact = \App\Models\Setting::allInGroup('contact');

    $email = trim((string) ($contact['contact_email'] ?? ''));
    $phone = trim((string) ($contact['contact_phone'] ?? ''));
    $instagram = ltrim(trim((string) ($contact['contact_instagram'] ?? '')), '@');
    $address = trim((string) ($contact['contact_address'] ?? ''));
    $note = trim((string) ($contact['footer_note'] ?? ''));

    // tel: baglantisi bosluk ve parantez kabul etmiyor.
    $phoneHref = preg_replace('/[^0-9+]/', '', $phone);
@endphp

@if ($email !== '' || $phone !== '' || $instagram !== '' || $address !== '' || $note !== '')
    <footer class="esp ftr">
        @if ($email !== '')
            <span>
                <a href="mailto:{{ $email }}">{{ $email }}</a>
            </span>
        @endif

        @if ($phone !== '')
            <span>
                <a href="tel:{{ $phoneHref }}">{{ $phone }}</a>
            </span>
        @endif

        @if ($instagram !== '')
            <span>
                <a href="https://instagram.com/{{ $instagram }}" target="_blank" rel="noopener noreferrer">
                    &#64;{{ $instagram }}
                </a>
            </span>
        @endif

        @if ($address !== '')
            <span>{{ $address }}</span>
        @endif

        @if ($note !== '')
            <span class="ftr__note">{{ $note }}</span>
        @endif
    </footer>
@endif
