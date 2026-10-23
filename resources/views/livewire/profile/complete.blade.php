<div class="mx-auto flex w-full max-w-xl flex-col gap-6">

    <div>
        <flux:heading size="xl">Profilini tamamla</flux:heading>
        <flux:text class="mt-1">
            Randevu alabilmek için bu bilgilere ihtiyacımız var. Merkezde bir aksaklık
            olduğunda sana ulaşabilmek ve kullanım raporlarını çıkarabilmek için.
        </flux:text>
    </div>

    @if (session('status'))
        <flux:callout variant="warning" icon="exclamation-triangle" :heading="session('status')" />
    @endif

    @if ($savedMessage)
        <flux:callout variant="success" icon="check-circle" :heading="$savedMessage">
            <flux:button :href="route('reservations.create')" variant="primary" size="sm" wire:navigate>
                Randevu al
            </flux:button>
        </flux:callout>
    @endif

    <form wire:submit="save" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">

        <flux:input wire:model="name" label="Ad soyad" />

        <div class="grid gap-5 sm:grid-cols-2">
            <flux:input wire:model="studentNo" label="Öğrenci numarası" />
            <flux:input wire:model="phone" label="Telefon" type="tel" placeholder="05XX XXX XX XX" />
        </div>

        <flux:select wire:model="faculty" label="Fakülte / yüksekokul">
            <flux:select.option value="">Seç...</flux:select.option>

            @foreach ($facultyGroups as $groupName => $faculties)
                <optgroup label="{{ $groupName }}">
                    @foreach ($faculties as $facultyName)
                        <flux:select.option value="{{ $facultyName }}">{{ $facultyName }}</flux:select.option>
                    @endforeach
                </optgroup>
            @endforeach
        </flux:select>

        <flux:input wire:model="department" label="Bölüm" placeholder="Bilgisayar Mühendisliği" />

        <div class="flex items-center justify-between gap-3">
            <flux:text class="text-sm">
                @if ($isComplete)
                    Profilin tamam.
                @else
                    Tüm alanlar zorunlu.
                @endif
            </flux:text>

            <flux:button type="submit" variant="primary">Kaydet</flux:button>
        </div>
    </form>

    <flux:text class="text-sm">
        Bu bilgiler yalnızca merkezin yöneticileri tarafından görülür.
        Ayrıntılar için <flux:link :href="route('kvkk')" target="_blank">aydınlatma metni</flux:link>.
    </flux:text>
</div>
