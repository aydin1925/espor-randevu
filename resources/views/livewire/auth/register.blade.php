<x-layouts::auth :title="__('Register')">
    @php
        $domains = config('espor.allowed_email_domains');
    @endphp

    {{-- Aciklama satiri alan adi kisitini soyluyor. Onceden bu kural
         yalnizca e-posta alaninin placeholder'inda gizliydi; ogrenci
         kisisel adresiyle deneyip hata aliyordu. --}}
    <x-auth-header
        :title="__('Create an account')"
        :description="$domains
            ? 'Yalnızca @'.$domains[0].' uzantılı üniversite adresiyle kayıt olunabilir.'
            : __('Enter your details below to create your account')"
    />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('register.store') }}" class="grid gap-5">
        @csrf

        <div class="au__fields">
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                {{-- Bilesen niteliginde {{ }} calismaz, deger olarak gecirilir;
                     bu yuzden ":" ile baglaniyor. --}}
                :placeholder="$domains ? 'ad.soyad@'.$domains[0] : 'ornek@eposta.com'"
            />

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />
        </div>

        {{-- KVKK acik rizasi: randevu ekranindaki kural onayiyla ayni
             kutu (.rule). Ayni anlamdaki iki onay ayni bicimde olmali.

             Baglanti etiketin DISINDA: <label for> icindeki bir
             baglantiya tiklamak hem sayfayi aciyor hem kutuyu
             isaretliyordu. --}}
        <div>
            <div class="rule">
                <input
                    type="checkbox"
                    class="rule__box"
                    id="kvkk"
                    name="kvkk"
                    value="1"
                    @checked(old('kvkk'))
                >
                <span class="rule__t">
                    <label for="kvkk">Kişisel verilerimin işlenmesine onay veriyorum.</label>
                    <a href="{{ route('kvkk') }}" target="_blank">Aydınlatma metnini oku</a>
                </span>
            </div>

            @error('kvkk')
                <p class="au__err">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="go" data-test="register-user-button">
            {{ __('Create account') }}
        </button>
    </form>

    <x-google-button />

    <p class="au__foot">
        {{ __('Already have an account?') }}
        <a href="{{ route('login') }}" wire:navigate>{{ __('Log in') }}</a>
    </p>
</x-layouts::auth>
