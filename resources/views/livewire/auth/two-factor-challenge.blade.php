<x-layouts::auth :title="__('Two-factor authentication')">
    {{-- Iki durum tek ekranda: dogrulama kodu ve kurtarma kodu.
         Alpine yalnizca hangi alanin gorundugunu ve odagin nereye
         gittigini tutuyor; gonderim normal form POST'u. --}}
    <div
        x-cloak
        x-data="{
            showRecoveryInput: @js($errors->has('recovery_code')),
            code: '',
            recovery_code: '',
            focusOtp() {
                this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
            },
            init() {
                if (! this.showRecoveryInput) {
                    this.focusOtp();
                }
            },
            toggleInput() {
                this.showRecoveryInput = ! this.showRecoveryInput;

                this.code = '';
                this.recovery_code = '';

                $nextTick(() => {
                    this.showRecoveryInput
                        ? this.$refs.recovery_code?.focus()
                        : this.focusOtp();
                });
            },
        }"
        class="grid gap-5"
    >
        <div x-show="! showRecoveryInput">
            <x-auth-header
                :title="__('Authentication code')"
                :description="__('Enter the authentication code provided by your authenticator application.')"
            />
        </div>

        <div x-show="showRecoveryInput">
            <x-auth-header
                :title="__('Recovery code')"
                :description="__('Please confirm access to your account by entering one of your emergency recovery codes.')"
            />
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="grid gap-5">
            @csrf

            <div x-show="! showRecoveryInput" x-ref="otp">
                <flux:otp
                    x-model="code"
                    length="6"
                    name="code"
                    label="OTP Code"
                    label:sr-only
                />
            </div>

            <div x-show="showRecoveryInput">
                <flux:input
                    type="text"
                    name="recovery_code"
                    :label="__('Recovery code')"
                    x-ref="recovery_code"
                    x-bind:required="showRecoveryInput"
                    autocomplete="one-time-code"
                    x-model="recovery_code"
                />

                @error('recovery_code')
                    <p class="au__err">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="go">{{ __('Continue') }}</button>
        </form>

        <p class="au__foot">
            {{ __('or you can') }}
            <button type="button" class="au__link" x-show="! showRecoveryInput" @click="toggleInput()">
                {{ __('login using a recovery code') }}
            </button>
            <button type="button" class="au__link" x-show="showRecoveryInput" @click="toggleInput()">
                {{ __('login using an authentication code') }}
            </button>
        </p>
    </div>
</x-layouts::auth>
