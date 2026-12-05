@php
    use App\Enums\DeviceStatus;

    $openCount = $devices->where('status', DeviceStatus::Active)->count();
    $downCount = $devices->count() - $openCount;
@endphp

<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Cihazlar</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Merkezdeki bilgisayar ve konsollar. Bakımda veya pasif olan cihazlara randevu verilmez.
        </p>
    </div>

    @if ($savedMessage)
        <flux:callout variant="success" icon="check-circle" :heading="$savedMessage" />
    @endif

    <div class="stats">
        <div class="stat">
            <div class="stat__k">Toplam cihaz</div>
            <div class="stat__v">{{ $devices->count() }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Randevuya açık</div>
            <div class="stat__v">{{ $openCount }}</div>
        </div>
        {{-- Vurgu yalnizca ilgilenilmesi gereken sayida: sifirsa
             kutu da sessiz kaliyor. --}}
        <div @class(['stat', 'stat--accent' => $downCount > 0])>
            <div class="stat__k">Kapalı</div>
            <div class="stat__v">{{ $downCount }}</div>
        </div>
    </div>

    {{-- Tablo yerine kutu izgarasi. Tabloda her sutun esit onemdeydi
         ve 375px'te son sutun ("Durumu degistir") kirpiliyordu; burada
         sorulan tek soru "hangi makine kapali" ve cevabi sol kenarin
         renginde. Kutunun tamami dugme, hedef buyuk. --}}
    <div class="fleet">
        @foreach ($devices as $device)
            @php
                $tone = match ($device->status) {
                    DeviceStatus::Active => 'ok',
                    DeviceStatus::Maintenance => 'pending',
                    DeviceStatus::Inactive => 'done',
                };
            @endphp

            <button
                type="button"
                @class([
                    'rig',
                    'rig--down' => $device->status === DeviceStatus::Maintenance,
                    'rig--off' => $device->status === DeviceStatus::Inactive,
                ])
                wire:key="dev-{{ $device->id }}"
                wire:click="edit({{ $device->id }})"
                aria-label="{{ $device->code }} durumunu değiştir"
            >
                <span class="rig__top">
                    <span class="rig__code">{{ $device->code }}</span>

                    {{-- Aktif cihazda rozet YOK. On tane yesil rozet,
                         onemli olan iki turuncuyu bastiriyordu; "sorunsuz"
                         zaten sol kenarin rengi ve rozetin yoklugu. --}}
                    @if ($device->status !== DeviceStatus::Active)
                        <span class="status status--{{ $tone }}"><i></i> {{ $device->status->label() }}</span>
                    @endif
                </span>

                <span class="rig__meta">
                    {{ $device->type->label() }} · {{ $device->capacity }} kişi
                    @if ($device->name)
                        · {{ $device->name }}
                    @endif
                </span>

                @if ($device->status_note)
                    <span class="rig__note">{{ $device->status_note }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <flux:modal name="device-status" class="md:w-96">
        <form wire:submit="save" class="space-y-6">
            <div>
                <flux:heading size="lg">Cihaz durumu</flux:heading>
                <flux:text class="mt-2">{{ $editingCode }}</flux:text>
            </div>

            <flux:select wire:model="status" label="Durum">
                @foreach ($statuses as $case)
                    <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>

            <flux:textarea
                wire:model="statusNote"
                label="Açıklama"
                placeholder="Örn. anakart arızası, serviste"
                rows="3"
            />

            <div class="flex gap-2">
                <flux:spacer />

                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">Kaydet</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
