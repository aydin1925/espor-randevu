<div class="flex flex-col gap-6">
    <div>
        <flux:heading size="xl">Cihazlar</flux:heading>
        <flux:text class="mt-1">
            Merkezdeki bilgisayar ve konsollar. Bakımda veya pasif olan cihazlara randevu verilmez.
        </flux:text>
    </div>

    @if ($savedMessage)
        <flux:callout variant="success" icon="check-circle" :heading="$savedMessage" />
    @endif

    <flux:table>
        <flux:table.columns>
            <flux:table.column>Kod</flux:table.column>
            <flux:table.column>Tür</flux:table.column>
            <flux:table.column>Kapasite</flux:table.column>
            <flux:table.column>Durum</flux:table.column>
            <flux:table.column>Açıklama</flux:table.column>
            <flux:table.column></flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($devices as $device)
                <flux:table.row :key="$device->id">
                    <flux:table.cell class="font-medium">{{ $device->code }}</flux:table.cell>

                    <flux:table.cell>{{ $device->type->label() }}</flux:table.cell>

                    <flux:table.cell>{{ $device->capacity }} kişi</flux:table.cell>

                    <flux:table.cell>
                        <flux:badge
                            size="sm"
                            :color="match ($device->status) {
                                \App\Enums\DeviceStatus::Active => 'green',
                                \App\Enums\DeviceStatus::Maintenance => 'amber',
                                \App\Enums\DeviceStatus::Inactive => 'zinc',
                            }"
                        >
                            {{ $device->status->label() }}
                        </flux:badge>
                    </flux:table.cell>

                    <flux:table.cell class="text-zinc-500">
                        {{ $device->status_note ?: '—' }}
                    </flux:table.cell>

                    <flux:table.cell class="text-end">
                        <flux:button size="sm" variant="ghost" wire:click="edit({{ $device->id }})">
                            Durumu değiştir
                        </flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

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
