<x-layouts::auth :title="__('Reset password')">
    <x-auth-header
        :title="__('Reset password')"
        :description="__('Please enter your new password below')"
    />

    <x-auth-session-status :status="session('status')" />

    <form method="POST" action="{{ route('password.update') }}" class="grid gap-5">
        @csrf

        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <div class="au__fields">
            <flux:input
                name="email"
                value="{{ request('email') }}"
                :label="__('Email')"
                type="email"
                required
                autocomplete="email"
            />

            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autofocus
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

        <button type="submit" class="go" data-test="reset-password-button">
            {{ __('Reset password') }}
        </button>
    </form>
</x-layouts::auth>
