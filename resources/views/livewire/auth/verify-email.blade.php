<x-layouts::auth :title="__('Email verification')">
    {{-- Bu ekran kayittan sonraki duvardir: ogrenci burada ne
         yapacagini bilmiyorsa sistemi birakip gidiyor. O yuzden
         adres acikca yaziyor, spam uyarisi var ve iki eylem
         (yeniden gonder / cikis) ayri agirlikta duruyor. --}}
    <x-auth-header :title="__('Email verification')" />

    <p class="au__p">
        <b>{{ auth()->user()?->email }}</b> adresine bir doğrulama bağlantısı
        gönderdik. Bağlantıya tıkladıktan sonra randevu alabilirsin.
    </p>

    @if (session('status') === 'verification-link-sent')
        <div class="au__note au__note--ok">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @else
        <div class="au__note">
            Posta birkaç dakika gecikebilir. Gelen kutunda yoksa
            <b>spam / gereksiz</b> klasörüne bak.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf

        <button type="submit" class="go">
            {{ __('Resend verification email') }}
        </button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="au__foot">
        @csrf

        <button type="submit" class="au__link" data-test="logout-button">
            {{ __('Log out') }}
        </button>
    </form>
</x-layouts::auth>
