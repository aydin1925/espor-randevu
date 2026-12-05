<section class="w-full">
    <x-settings.layout>
        <flux:heading level="2" class="sr-only">{{ __('Appearance settings') }}</flux:heading>

        <div class="panel">
            <div class="panel__head">
                <h2 class="panel__title">{{ __('Appearance') }}</h2>
                <span class="panel__note">{{ __('Update the appearance settings for your account') }}</span>
            </div>

            <div class="panel__body">
                <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                    <flux:radio value="light" icon="sun">{{ __('Light') }}</flux:radio>
                    <flux:radio value="dark" icon="moon">{{ __('Dark') }}</flux:radio>
                    <flux:radio value="system" icon="computer-desktop">{{ __('System') }}</flux:radio>
                </flux:radio.group>

                {{-- Bu secim sunucuda degil tarayicida saklaniyor
                     (localStorage). Baska bir bilgisayardan girince
                     varsayilan tema geri gelir - bunu soylemek
                     "ayarim kayboldu" sorusunu bastan kesiyor. --}}
                <p class="panel__text mt-4">
                    Bu tercih kullandığın tarayıcıda saklanır; başka bir cihazdan
                    girdiğinde yeniden seçmen gerekir. <b>Sistem</b> seçilirse
                    işletim sistemindeki açık/koyu ayarı izlenir.
                </p>
            </div>
        </div>
    </x-settings.layout>
</section>
