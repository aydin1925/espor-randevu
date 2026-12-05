@php
    // Kac alan dolu: dugmenin yanindaki durum satirini besliyor.
    // Bileşende degil burada, cunku bu bir GORUNUM sorusu - kaydin
    // gecerliligine save() icindeki dogrulama karar veriyor.
    $required = [
        'name' => $name,
        'studentNo' => $studentNo,
        'phone' => $phone,
        'faculty' => $faculty,
        'department' => $department,
    ];

    $filled = count(array_filter($required, fn ($value) => trim((string) $value) !== ''));
    $total = count($required);
@endphp

<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Profilini tamamla</h1>
        <p class="mt-1 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
            Randevu alabilmek için bu bilgilere ihtiyacımız var: merkezde bir aksaklık
            olduğunda sana ulaşabilmek ve kullanım raporlarını çıkarabilmek için.
        </p>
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

    <form wire:submit="save" class="panel max-w-2xl">
        <div class="panel__head">
            <h2 class="panel__title">Öğrenci bilgileri</h2>
            <span class="panel__note">Yalnızca merkez yöneticileri görür</span>
        </div>

        <div class="fieldrow fieldrow--two">
            <div class="fieldrow__wide">
                <flux:input wire:model="name" label="Ad soyad" autocomplete="name" />
            </div>

            <flux:input wire:model="studentNo" label="Öğrenci numarası" inputmode="numeric" />

            <flux:input wire:model="phone" label="Telefon" type="tel" placeholder="05XX XXX XX XX" />

            <div class="fieldrow__wide">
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
            </div>

            <div class="fieldrow__wide">
                <flux:input wire:model="department" label="Bölüm" placeholder="Bilgisayar Mühendisliği" />
            </div>
        </div>

        {{-- Durum satiri dugmenin yaninda: "daha ne kaldi" sorusunun
             cevabi, basmadan once gorulebilecek yerde. --}}
        <div class="panel__foot">
            <span class="panel__state">
                @if ($isComplete)
                    Profilin tamam. Bilgilerini buradan güncelleyebilirsin.
                @else
                    <b>{{ $filled }}/{{ $total }}</b> alan dolu — hepsi zorunlu.
                @endif
            </span>

            <button type="submit" class="go" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">Kaydet</span>
                <span wire:loading wire:target="save">Kaydediliyor…</span>
            </button>
        </div>
    </form>

    <p class="max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
        Bu bilgiler yalnızca merkezin yöneticileri tarafından görülür.
        Ayrıntılar için <flux:link :href="route('kvkk')" target="_blank">aydınlatma metni</flux:link>.
    </p>
</div>
