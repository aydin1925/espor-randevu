<x-layouts::auth :title="__('Forgot password')">
    <x-auth-header
        :title="__('Forgot password')"
        :description="__('Enter your email to receive a password reset link')"
    />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="grid gap-5">
        @csrf

        <div class="au__fields">
            <flux:input
                name="email"
                :label="__('Email address')"
                type="email"
                required
                autofocus
                :placeholder="config('espor.allowed_email_domains')
                    ? 'ad.soyad@'.config('espor.allowed_email_domains')[0]
                    : 'ornek@eposta.com'"
            />
        </div>

        <button type="submit" class="go" data-test="email-password-reset-link-button">
            {{ __('Email password reset link') }}
        </button>
    </form>

    <p class="au__foot">
        {{ __('Or, return to') }}
        <a href="{{ route('login') }}" wire:navigate>{{ __('log in') }}</a>
    </p>
</x-layouts::auth>
