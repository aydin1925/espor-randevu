<div class="flex flex-col gap-6">

    <div>
        <flux:heading size="xl">Randevu al</flux:heading>
        <flux:text class="mt-1">Cihaz türünü ve kişi sayısını seç, sonra uygun saatleri işaretle.</flux:text>
    </div>

    <x-announcement-list :announcements="$announcements" />

    @if ($successMessage)
        <flux:callout variant="success" icon="check-circle" :heading="$successMessage" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- 1. adim: cihaz turu --}}
    <div class="grid grid-cols-2 gap-3">
        @foreach ([['pc', 'Bilgisayar', 'computer-desktop'], ['console', 'PlayStation', 'puzzle-piece']] as [$value, $label, $icon])
            <button
                type="button"
                aria-label="{{ $label }} seç"
                aria-pressed="{{ $deviceType === $value ? 'true' : 'false' }}"
                wire:click="$set('deviceType', '{{ $value }}')"
                @class([
                    'rounded-lg border p-4 text-center transition',
                    'border-2 border-blue-500 bg-blue-50 dark:bg-blue-950/40' => $deviceType === $value,
                    'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' => $deviceType !== $value,
                ])
            >
                <flux:icon :name="$icon" class="mx-auto size-6" />
                <div class="mt-1 text-sm">{{ $label }}</div>
            </button>
        @endforeach
    </div>

    {{-- 2. adim: kisi sayisi --}}
    <flux:select wire:model.live="personCount" label="Kaç kişi geleceksiniz?">
        @for ($i = 1; $i <= 10; $i++)
            <flux:select.option value="{{ $i }}">{{ $i }} kişi</flux:select.option>
        @endfor
    </flux:select>

    <flux:text class="-mt-3 text-sm">
        Bu seçim için <span class="font-medium">{{ $requiredDevices }}</span> cihaz gerekiyor.
        Yeterli boş cihazı olmayan saatler kapalı görünür.
    </flux:text>

    {{-- 3. adim: gun ve saatler --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">

        <div class="mb-4 flex items-center justify-between border-b border-zinc-200 pb-3 dark:border-zinc-700">
            <flux:button size="sm" variant="ghost" wire:click="previousDay" :disabled="! $canGoBack" icon="chevron-left" />

            <span class="text-sm">
                {{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('d F Y, l') }}
            </span>

            <flux:button size="sm" variant="ghost" wire:click="nextDay" icon="chevron-right" />
        </div>

        @php $dividerShown = false; @endphp

        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-6">
            @foreach ($tiles as $tile)

                @if ($tile['isNextDay'] && ! $dividerShown)
                    @php $dividerShown = true; @endphp
                    <div class="col-span-full mt-2 border-t border-dashed border-zinc-300 pt-3 text-xs text-zinc-500 dark:border-zinc-600">
                        {{ \Carbon\CarbonImmutable::parse($tile['date'])->translatedFormat('d F, l') }} — ertesi gün
                    </div>
                @endif

                <button
                    type="button"
                    aria-label="{{ \Carbon\CarbonImmutable::parse($tile['date'])->translatedFormat('d F') }} {{ $tile['label'] }} · {{ $tile['total'] - $tile['busy'] }} cihaz boş{{ $tile['selectable'] ? '' : ' (seçilemez)' }}"
                    aria-pressed="{{ $tile['selected'] ? 'true' : 'false' }}"
                    wire:click="selectHour('{{ $tile['date'] }}', {{ $tile['hour'] }})"
                    @disabled(! $tile['selectable'])
                    @class([
                        'rounded-lg border px-2 py-2.5 text-center transition',
                        'border-2 border-blue-500 bg-blue-50 dark:bg-blue-950/40' => $tile['selected'],
                        'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' => $tile['selectable'] && ! $tile['selected'],
                        'cursor-not-allowed border-zinc-200 opacity-40 dark:border-zinc-700' => ! $tile['selectable'],
                    ])
                >
                    <div class="text-sm">{{ $tile['label'] }}</div>
                    <div @class([
                        'mt-0.5 text-xs',
                        'text-red-600 dark:text-red-400' => $tile['free'] === 0,
                        'text-amber-600 dark:text-amber-400' => $tile['free'] > 0 && $tile['free'] < $requiredDevices,
                        'text-green-700 dark:text-green-400' => $tile['free'] >= $requiredDevices,
                    ])>
                        {{ $tile['busy'] }}/{{ $tile['total'] }}
                    </div>
                </button>
            @endforeach
        </div>

        @if ($tiles === [])
            <flux:text class="py-6 text-center">Bu gün için randevuya açık saat yok.</flux:text>
        @endif
    </div>

    {{-- 4. adim: grup bilgileri --}}
    @if ($personCount > 1)
        <div class="flex flex-col gap-4 rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div>
                <flux:heading size="lg">Yanındakiler</flux:heading>
                <flux:text class="mt-1">
                    Senin dışındaki {{ $personCount - 1 }} kişinin bilgisi gerekiyor.
                </flux:text>
            </div>

            @foreach ($people as $index => $person)
                <div class="grid gap-3 border-t border-zinc-200 pt-4 sm:grid-cols-2 dark:border-zinc-700">
                    <flux:input wire:model="people.{{ $index }}.first_name" label="Ad" />
                    <flux:input wire:model="people.{{ $index }}.last_name" label="Soyad" />
                    <flux:input wire:model="people.{{ $index }}.department" label="Bölüm" />
                    <flux:input wire:model="people.{{ $index }}.student_no" label="Öğrenci no" />
                    <flux:input wire:model="people.{{ $index }}.phone" label="Telefon" class="sm:col-span-2" />
                </div>
            @endforeach
        </div>
    @endif

    <flux:textarea wire:model="studentNote" label="Not (isteğe bağlı)" rows="2"
        placeholder="Eklemek istediğin bir şey varsa yaz" />

    {{-- Ozet ve gonderim --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
        <div class="text-sm">
            @if ($summary)
                <span class="font-medium">
                    {{ $summary['starts']->format('d.m.Y H:i') }} – {{ $summary['ends']->format('H:i') }}
                </span>
                <span class="text-zinc-500">
                    · {{ $summary['hours'] }} saat · {{ $requiredDevices }} cihaz · {{ $personCount }} kişi
                </span>
            @else
                <span class="text-zinc-500">Henüz saat seçilmedi</span>
            @endif
        </div>

        <div class="flex gap-2">
            @if ($summary)
                <flux:button size="sm" variant="ghost" wire:click="clearSelection">Seçimi temizle</flux:button>
            @endif

            <flux:button variant="primary" wire:click="submit" :disabled="! $summary">
                Talebi gönder
            </flux:button>
        </div>
    </div>
</div>
