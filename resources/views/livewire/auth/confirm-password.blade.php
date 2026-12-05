<x-layouts::auth :title="__('Confirm password')">
    <x-auth-header
        :title="__('Confirm password')"
        :description="__('This is a secure area of the application. Please confirm your password before continuing.')"
    />

    <x-auth-session-status :status="session('status')" />

    <x-passkey-verify
        options-route="passkey.confirm-options"
        submit-route="passkey.confirm"
        :label="__('Confirm with passkey')"
        :loading-label="__('Confirming...')"
        :separator="__('Or confirm with password')"
    />

    <form method="POST" action="{{ route('password.confirm.store') }}" class="grid gap-5">
        @csrf

        <div class="au__fields">
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autofocus
                autocomplete="current-password"
                viewable
            />
        </div>

        <button type="submit" class="go" data-test="confirm-password-button">
            {{ __('Confirm') }}
        </button>
    </form>
</x-layouts::auth>
