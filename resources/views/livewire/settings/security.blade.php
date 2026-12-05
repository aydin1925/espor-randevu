<section class="w-full">
    <x-settings.layout>
        <flux:heading level="2" class="sr-only">{{ __('Security settings') }}</flux:heading>

        {{-- ---------- sifre ---------- --}}
        <form method="POST" wire:submit="updatePassword" class="panel">
            <div class="panel__head">
                <h2 class="panel__title">{{ __('Update password') }}</h2>
            </div>

            <div class="fieldrow">
                <flux:input
                    wire:model="current_password"
                    :label="__('Current password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    viewable
                />
                <flux:input
                    wire:model="password"
                    :label="__('New password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
                <flux:input
                    wire:model="password_confirmation"
                    :label="__('Confirm password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
            </div>

            <div class="panel__foot">
                <span class="panel__state">{{ __('Ensure your account is using a long, random password to stay secure') }}</span>
                <button type="submit" class="go" data-test="update-password-button">{{ __('Save') }}</button>
            </div>
        </form>

        {{-- ---------- iki adimli dogrulama ---------- --}}
        @if ($canManageTwoFactor)
            <div class="panel" wire:cloak>
                <div class="panel__head">
                    <h2 class="panel__title">{{ __('Two-factor authentication') }}</h2>

                    <span class="status status--{{ $twoFactorEnabled ? 'ok' : 'done' }}">
                        <i></i> {{ $twoFactorEnabled ? 'Açık' : 'Kapalı' }}
                    </span>
                </div>

                <div class="panel__body">
                    @if ($twoFactorEnabled)
                        <p class="panel__text">
                            {{ __('You will be prompted for a secure, random pin during login, which you can retrieve from the TOTP-supported application on your phone.') }}
                        </p>

                        <div class="panel__acts">
                            <button type="button" class="btn-no" wire:click="disable">{{ __('Disable 2FA') }}</button>
                        </div>
                    @else
                        <p class="panel__text">
                            {{ __('When you enable two-factor authentication, you will be prompted for a secure pin during login. This pin can be retrieved from a TOTP-supported application on your phone.') }}
                        </p>

                        <div class="panel__acts">
                            <button type="button" class="btn-ok" wire:click="enable">{{ __('Enable 2FA') }}</button>
                        </div>
                    @endif
                </div>

                @if ($twoFactorEnabled)
                    <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
                @endif
            </div>
        @endif

        {{-- ---------- passkey'ler ---------- --}}
        @if ($canManagePasskeys)
            <div class="panel" wire:cloak>
                <div class="panel__head">
                    <h2 class="panel__title">{{ __('Passkeys') }}</h2>
                    <span class="panel__note">{{ __('Manage your passkeys for passwordless sign-in') }}</span>
                </div>

                @forelse ($passkeys as $passkey)
                    <div class="lrow" wire:key="pk-{{ $passkey['id'] }}">
                        <span class="lrow__icon"><flux:icon.key /></span>

                        <div class="lrow__b">
                            <div class="lrow__t">
                                {{ $passkey['name'] }}
                                @if ($passkey['authenticator'])
                                    <span class="tag">{{ $passkey['authenticator'] }}</span>
                                @endif
                            </div>

                            <div class="lrow__s">
                                {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                @if ($passkey['last_used_at_diff'])
                                    · {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                @endif
                            </div>
                        </div>

                        <div class="lrow__act">
                            <button
                                type="button"
                                class="iconbtn"
                                wire:click="confirmDelete({{ $passkey['id'] }})"
                                aria-label="{{ $passkey['name'] }} passkey'ini kaldır"
                            >
                                <flux:icon.trash />
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="panel__body">
                        <div class="lrow__t">{{ __('No passkeys yet') }}</div>
                        <p class="panel__text mt-1.5">{{ __('Add a passkey to sign in without a password') }}.</p>
                    </div>
                @endforelse

                <div class="panel__foot">
                    <x-passkey-registration />
                </div>
            </div>
        @endif
    </x-settings.layout>

    {{-- 2FA kurulum penceresi: QR, dogrulama kodu ve elle giris
         anahtari. Icerigi kendi duzenine sahip bir diyalog, oldugu
         gibi birakildi. --}}
    @if ($canManageTwoFactor)
        <flux:modal
            name="two-factor-setup-modal"
            class="max-w-md md:min-w-md"
            @close="closeModal"
            wire:model="showModal"
        >
            <div class="space-y-6">
                <div class="flex flex-col items-center space-y-4">
                    <div class="p-0.5 w-auto rounded-full border border-stone-100 dark:border-stone-600 bg-white dark:bg-stone-800 shadow-sm">
                        <div class="p-2.5 rounded-full border border-stone-200 dark:border-stone-600 overflow-hidden bg-stone-100 dark:bg-stone-200 relative">
                            <div class="flex items-stretch absolute inset-0 w-full h-full divide-x [&>div]:flex-1 divide-stone-200 dark:divide-stone-300 justify-around opacity-50">
                                @for ($i = 1; $i <= 5; $i++)
                                    <div></div>
                                @endfor
                            </div>

                            <div class="flex flex-col items-stretch absolute w-full h-full divide-y [&>div]:flex-1 inset-0 divide-stone-200 dark:divide-stone-300 justify-around opacity-50">
                                @for ($i = 1; $i <= 5; $i++)
                                    <div></div>
                                @endfor
                            </div>

                            <flux:icon.qr-code class="relative z-20 dark:text-accent-foreground"/>
                        </div>
                    </div>

                    <div class="space-y-2 text-center">
                        <flux:heading size="lg">{{ $this->modalConfig['title'] }}</flux:heading>
                        <flux:text>{{ $this->modalConfig['description'] }}</flux:text>
                    </div>
                </div>

                @if ($showVerificationStep)
                    <div class="space-y-6">
                        <div
                            class="flex flex-col items-center space-y-3 justify-center"
                            x-data
                            x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                        >
                            <flux:otp
                                name="code"
                                wire:model="code"
                                length="6"
                                label="OTP Code"
                                label:sr-only
                                class="mx-auto"
                            />
                        </div>

                        <div class="flex items-center space-x-3">
                            <flux:button
                                variant="outline"
                                class="flex-1"
                                wire:click="resetVerification"
                            >
                                {{ __('Back') }}
                            </flux:button>

                            <flux:button
                                variant="primary"
                                class="flex-1"
                                wire:click="confirmTwoFactor"
                                x-bind:disabled="$wire.code.length < 6"
                            >
                                {{ __('Confirm') }}
                            </flux:button>
                        </div>
                    </div>
                @else
                    @error('setupData')
                        <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}"/>
                    @enderror

                    <div class="flex justify-center">
                        <div class="relative w-64 overflow-hidden border rounded-lg border-stone-200 dark:border-stone-700 aspect-square">
                            @empty($qrCodeSvg)
                                <div class="absolute inset-0 flex items-center justify-center bg-white dark:bg-stone-700 animate-pulse">
                                    <flux:icon.loading/>
                                </div>
                            @else
                            <div x-data class="flex items-center justify-center h-full p-4">
                                <div
                                    class="bg-white p-3 rounded"
                                    :style="($flux.appearance === 'dark' || ($flux.appearance === 'system' && $flux.dark)) ? 'filter: invert(1) brightness(1.5)' : ''"
                                >
                                        {!! $qrCodeSvg !!}
                                    </div>
                                </div>
                            @endempty
                        </div>
                    </div>

                    <div>
                        <flux:button
                            :disabled="$errors->has('setupData')"
                            variant="primary"
                            class="w-full"
                            wire:click="showVerificationIfNecessary"
                        >
                            {{ $this->modalConfig['buttonText'] }}
                        </flux:button>
                    </div>

                    <div class="space-y-4">
                        <div class="relative flex items-center justify-center w-full">
                            <div class="absolute inset-0 w-full h-px top-1/2 bg-stone-200 dark:bg-stone-600"></div>
                            <span class="relative px-2 text-sm bg-white dark:bg-stone-800 text-stone-600 dark:text-stone-400">
                                {{ __('or, enter the code manually') }}
                            </span>
                        </div>

                        <div
                            class="flex items-center space-x-2"
                            x-data="{
                                copied: false,
                                async copy() {
                                    try {
                                        await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                        this.copied = true;
                                        setTimeout(() => this.copied = false, 1500);
                                    } catch (e) {
                                        console.warn('Could not copy to clipboard');
                                    }
                                }
                            }"
                        >
                            <div class="flex items-stretch w-full border rounded-xl dark:border-stone-700">
                                @empty($manualSetupKey)
                                    <div class="flex items-center justify-center w-full p-3 bg-stone-100 dark:bg-stone-700">
                                        <flux:icon.loading variant="mini"/>
                                    </div>
                                @else
                                    <input
                                        type="text"
                                        readonly
                                        value="{{ $manualSetupKey }}"
                                        class="w-full p-3 bg-transparent outline-none text-stone-900 dark:text-stone-100"
                                    />

                                    <button
                                        @click="copy()"
                                        class="px-3 transition-colors border-l cursor-pointer border-stone-200 dark:border-stone-600"
                                    >
                                        <flux:icon.document-duplicate x-show="!copied" variant="outline"></flux:icon>
                                        <flux:icon.check
                                            x-show="copied"
                                            variant="solid"
                                            class="text-green-500"
                                        ></flux:icon>
                                    </button>
                                @endempty
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </flux:modal>
    @endif

    <flux:modal
        name="delete-passkey-modal"
        class="max-w-md md:min-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('Remove passkey') }}</flux:heading>
                <flux:text>
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </flux:text>
            </div>

            <div class="flex gap-3 justify-end">
                <flux:button
                    variant="outline"
                    wire:click="closeDeleteModal"
                >
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button
                    variant="danger"
                    wire:click="deletePasskey"
                >
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>
