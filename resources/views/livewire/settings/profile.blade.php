<section class="w-full">
    <x-settings.layout>
        <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

        <form wire:submit="updateProfileInformation" class="panel">
            <div class="panel__head">
                <h2 class="panel__title">{{ __('Profile') }}</h2>
                <span class="panel__note">{{ __('Update your name and email address') }}</span>
            </div>

            <div class="fieldrow">
                <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

                <div>
                    <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                    @if ($this->hasUnverifiedEmail)
                        <div class="au__note mt-2.5">
                            {{ __('Your email address is unverified.') }}

                            <button type="button" class="au__link" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Ogrenci numarasi, telefon, fakulte ve bolum bu ekranda
                 degil: randevu icin gereken alanlar tek yerde toplandi
                 (bkz. Livewire\Profile\Complete). Buradan oraya kopru. --}}
            <div class="panel__foot">
                <span class="panel__state">
                    Öğrenci numarası, telefon ve bölüm için
                    <a href="{{ route('profile.complete') }}" wire:navigate>profil bilgileri</a> sayfasına git.
                </span>

                <button type="submit" class="go">{{ __('Save') }}</button>
            </div>
        </form>

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
