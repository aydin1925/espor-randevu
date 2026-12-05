@props([
    'optionsRoute' => 'passkey.login-options',
    'submitRoute' => 'passkey.login',
    'label' => __('Sign in with a passkey'),
    'loadingLabel' => __('Authenticating...'),
    'separator' => __('Or continue with email'),
])

@assets
@vite('resources/js/passkeys.js')
@endassets

<div
    x-data="{
        supported: false,
        loading: false,
        error: null,
        updateSupport() {
            this.supported = Boolean(window.Passkeys?.isSupported());
        },
        init() {
            this.updateSupport();

            window.addEventListener('passkeys:ready', () => this.updateSupport(), { once: true });
        },
        async verify() {
            this.loading = true;
            this.error = null;
            try {
                const response = await window.Passkeys.verify({
                    routes: {
                        options: '{{ route($optionsRoute) }}',
                        submit: '{{ route($submitRoute) }}',
                    },
                });
                Livewire.navigate(response.redirect || '/dashboard');
            } catch (e) {
                if (e.constructor?.name !== 'UserCancelledError') {
                    this.error = e.message;
                }
            } finally {
                this.loading = false;
            }
        },
    }"
>
    {{-- Passkey destegi yoksa hicbir sey cizilmiyor: desteklenmeyen
         bir yolu gostermek formu uzatmaktan baska bir sey yapmiyor. --}}
    <template x-if="supported">
        <div class="grid gap-3">
            <button type="button" class="au__oauth" x-on:click="verify()" x-bind:disabled="loading">
                <flux:icon.finger-print />

                <span x-show="! loading">{{ $label }}</span>
                <span x-show="loading" x-cloak>{{ $loadingLabel }}</span>
            </button>

            <p x-show="error" x-text="error" x-cloak class="au__err"></p>

            <div class="au__or">{{ $separator }}</div>
        </div>
    </template>
</div>
