<div class="flex flex-col gap-8">

    <div>
        <flux:heading size="xl">Takvim</flux:heading>
        <flux:text class="mt-1">Haftalık çalışma saatleri ve kapanışlar.</flux:text>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- Haftalik calisma saatleri --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Haftalık çalışma saatleri</flux:heading>
        <flux:text class="mt-1 mb-4">
            Merkez 24 saat açıksa 0 – 24 bırak. Bu sınır, öğrenciye hangi saatlerin
            gösterileceğini belirler.
        </flux:text>

        <div class="flex flex-col gap-2">
            @foreach ($weekdays as $weekday => $label)
                <div class="flex flex-wrap items-center gap-3 border-t border-zinc-200 py-2 dark:border-zinc-700">
                    <div class="w-28 text-sm">{{ $label }}</div>

                    <flux:checkbox wire:model.live="hours.{{ $weekday }}.is_closed" label="Kapalı" />

                    @if (! ($hours[$weekday]['is_closed'] ?? false))
                        <div class="flex items-center gap-2">
                            <flux:select wire:model="hours.{{ $weekday }}.opens_hour" class="w-24">
                                @for ($h = 0; $h <= 23; $h++)
                                    <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</flux:select.option>
                                @endfor
                            </flux:select>

                            <span class="text-zinc-500">–</span>

                            <flux:select wire:model="hours.{{ $weekday }}.closes_hour" class="w-24">
                                @for ($h = 1; $h <= 24; $h++)
                                    <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h % 24) }}</flux:select.option>
                                @endfor
                            </flux:select>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <flux:button class="mt-4" variant="primary" size="sm" wire:click="saveHours">
            Çalışma saatlerini kaydet
        </flux:button>
    </div>

    {{-- Yeni kapanis --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Kapanış ekle</flux:heading>
        <flux:text class="mt-1 mb-4">
            Tatil, sınav haftası, turnuva veya tek cihazın bakımı.
            Aralıkta onaylı randevu varsa önce uyarılırsın.
        </flux:text>

        <div class="grid gap-4 sm:grid-cols-2">
            <flux:select wire:model="blockDeviceId" label="Kapsam">
                <flux:select.option value="">Tüm merkez</flux:select.option>
                @foreach ($devices as $device)
                    <flux:select.option value="{{ $device->id }}">
                        Sadece {{ $device->code }}
                    </flux:select.option>
                @endforeach
            </flux:select>

            <flux:input wire:model="blockReason" label="Sebep" placeholder="Turnuva" />

            <flux:input wire:model="blockStartsOn" type="date" label="Başlangıç tarihi" />
            <flux:input wire:model="blockEndsOn" type="date" label="Bitiş tarihi" />
        </div>

        <div class="mt-4">
            <flux:checkbox wire:model.live="blockWholeDay" label="Gün boyu" />
        </div>

        @if (! $blockWholeDay)
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="blockStartsHour" label="Başlangıç saati">
                    @for ($h = 0; $h <= 23; $h++)
                        <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</flux:select.option>
                    @endfor
                </flux:select>

                <flux:select wire:model="blockEndsHour" label="Bitiş saati">
                    @for ($h = 1; $h <= 24; $h++)
                        <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h % 24) }}</flux:select.option>
                    @endfor
                </flux:select>
            </div>
        @endif

        <flux:button class="mt-4" variant="primary" size="sm" wire:click="prepareBlock">
            Kapanış ekle
        </flux:button>
    </div>

    {{-- Mevcut kapanislar --}}
    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
        <flux:heading size="lg">Kapanışlar</flux:heading>

        @forelse ($blocks as $block)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 py-3 dark:border-zinc-700">
                <div>
                    <div class="text-sm font-medium">
                        {{ $block->starts_on->format('d.m.Y') }}
                        @if ($block->starts_on->ne($block->ends_on))
                            – {{ $block->ends_on->format('d.m.Y') }}
                        @endif

                        @if (! $block->isWholeDay())
                            <span class="font-normal text-zinc-500">
                                {{ sprintf('%02d:00', $block->starts_hour) }} – {{ sprintf('%02d:00', $block->ends_hour % 24) }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-0.5 text-sm text-zinc-500">
                        {{ $block->reason }}
                        · {{ $block->device?->code ?? 'Tüm merkez' }}
                        @if ($block->createdBy)
                            · {{ $block->createdBy->name }}
                        @endif
                    </div>
                </div>

                <flux:button
                    size="sm"
                    variant="ghost"
                    wire:click="deleteBlock({{ $block->id }})"
                    wire:confirm="Bu kapanışı kaldırmak istediğine emin misin? İptal edilen randevular geri gelmez."
                >
                    Kaldır
                </flux:button>
            </div>
        @empty
            <flux:text class="py-6 text-center">Tanımlı kapanış yok.</flux:text>
        @endforelse
    </div>

    {{-- Cakisma onayi --}}
    <flux:modal name="confirm-block" class="md:w-[32rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Bu kapanış randevuları iptal edecek</flux:heading>
                <flux:text class="mt-2">
                    Seçtiğin aralıkta {{ count($pendingConflicts) }} randevu var. Kapanışı
                    eklersen bu randevular iptal edilecek ve öğrencilere sebebiyle birlikte
                    e-posta gönderilecek. <span class="font-medium">Bu işlem geri alınamaz.</span>
                </flux:text>
            </div>

            <ul class="max-h-56 space-y-1 overflow-y-auto text-sm">
                @foreach ($pendingConflicts as $conflict)
                    <li class="rounded border border-zinc-200 px-3 py-2 dark:border-zinc-700">
                        {{ $conflict['label'] }}
                    </li>
                @endforeach
            </ul>

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>
                <flux:button variant="danger" wire:click="confirmBlock">
                    Kapanışı ekle ve iptal et
                </flux:button>
            </div>
        </div>
    </flux:modal>
</div>
