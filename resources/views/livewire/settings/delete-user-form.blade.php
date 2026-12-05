{{--
    Hesap silme. Kendi panelinde ve kirmizi kenarli: ayni sayfadaki
    "Kaydet" ile ayni agirlikta durmamali.
--}}
<section class="panel panel--danger">
    <div class="panel__head">
        <h2 class="panel__title">{{ __('Delete account') }}</h2>
    </div>

    <div class="panel__body">
        <p class="panel__text">
            {{ __('Delete your account and all of its resources') }}.
            Geçmiş randevuların, bıraktığın değerlendirmeler ve profil bilgilerin silinir.
            Bu işlem geri alınamaz.
        </p>

        <div class="panel__acts">
            <flux:modal.trigger name="confirm-user-deletion">
                <button type="button" class="btn-no"
                        x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
                    {{ __('Delete account') }}
                </button>
            </flux:modal.trigger>
        </div>
    </div>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form method="POST" wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

                <flux:subheading>
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </flux:subheading>
            </div>

            <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

            <div class="flex justify-end space-x-2 rtl:space-x-reverse">
                <flux:modal.close>
                    <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" type="submit">{{ __('Delete account') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
