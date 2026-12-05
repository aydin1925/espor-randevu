{{--
    Kurtarma kodlari. Kendi cercevesi yok: iki adimli dogrulama
    panelinin bir bolumu, cunku ikisi tek konu.
--}}
<div class="panel__sub" wire:cloak x-data="{ showRecoveryCodes: false }">

    <div class="lrow__t">{{ __('2FA recovery codes') }}</div>

    <p class="panel__text mt-1.5">
        {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
    </p>

    <div class="panel__acts">
        <button
            type="button"
            class="btn-quiet"
            x-show="! showRecoveryCodes"
            @click="showRecoveryCodes = true"
            aria-expanded="false"
            aria-controls="recovery-codes-section"
        >
            {{ __('View recovery codes') }}
        </button>

        <button
            type="button"
            class="btn-quiet"
            x-show="showRecoveryCodes"
            @click="showRecoveryCodes = false"
            aria-expanded="true"
            aria-controls="recovery-codes-section"
        >
            {{ __('Hide recovery codes') }}
        </button>

        @if (filled($recoveryCodes))
            <button
                type="button"
                class="btn-quiet"
                x-show="showRecoveryCodes"
                wire:click="regenerateRecoveryCodes"
            >
                {{ __('Regenerate codes') }}
            </button>
        @endif
    </div>

    <div
        id="recovery-codes-section"
        x-show="showRecoveryCodes"
        x-transition
        x-bind:aria-hidden="! showRecoveryCodes"
    >
        @error('recoveryCodes')
            <flux:callout class="mt-3" variant="danger" icon="x-circle" heading="{{ $message }}" />
        @enderror

        @if (filled($recoveryCodes))
            <div class="codes mt-3" role="list" aria-label="{{ __('Recovery codes') }}">
                @foreach ($recoveryCodes as $code)
                    <div role="listitem" wire:loading.class="opacity-50 animate-pulse">{{ $code }}</div>
                @endforeach
            </div>

            <p class="panel__text mt-2.5 text-xs">
                {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
            </p>
        @endif
    </div>
</div>
