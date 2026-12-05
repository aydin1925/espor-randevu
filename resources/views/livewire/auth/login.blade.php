<x-layouts::auth :title="__('Log in')">
    {{-- Baslik tek basina yeterli: alanlarin etiketleri zaten ne
         istendigini soyluyor, pano da ne oldugumuzu. --}}
    <x-auth-header :title="__('Log in to your account')" />

    <x-auth-session-status :status="session('status')" />

    <x-passkey-verify />

    <form method="POST" action="{{ route('login.store') }}" class="grid gap-5">
        @csrf

        <div class="au__fields">
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                :placeholder="config('espor.allowed_email_domains')
                    ? 'ad.soyad@'.config('espor.allowed_email_domains')[0]
                    : 'ornek@eposta.com'"
            />

            <div class="relative">
                <flux:input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />

                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="au__mini" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>

            <flux:checkbox name="remember" :label="__('Remember me')" :checked="old('remember')" />
        </div>

        <button type="submit" class="go" data-test="login-button">
            {{ __('Log in') }}
        </button>
    </form>

    <x-google-button />

    <p class="au__foot">
        {{ __('Don\'t have an account?') }}
        <a href="{{ route('register') }}" wire:navigate>{{ __('Sign up') }}</a>
    </p>
</x-layouts::auth>
