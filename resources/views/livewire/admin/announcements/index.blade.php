<div class="flex flex-col gap-6">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Duyurular</flux:heading>
            <flux:text class="mt-1">
                Öğrencilere ana sayfada ve randevu ekranında gösterilir.
            </flux:text>
        </div>

        <flux:button variant="primary" size="sm" wire:click="create">Yeni duyuru</flux:button>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @forelse ($announcements as $announcement)
        <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-medium">{{ $announcement->title }}</span>

                        <flux:badge size="sm" :color="$announcement->is_active ? 'green' : 'zinc'">
                            {{ $announcement->publishState() }}
                        </flux:badge>
                    </div>

                    <p class="mt-2 text-sm whitespace-pre-line text-zinc-600 dark:text-zinc-300">{{ $announcement->body }}</p>

                    <div class="mt-2 text-xs text-zinc-500">
                        {{ $announcement->created_at->format('d.m.Y H:i') }}
                        @if ($announcement->createdBy)
                            · {{ $announcement->createdBy->name }}
                        @endif
                    </div>
                </div>

                <div class="flex gap-2">
                    <flux:button size="sm" variant="ghost" wire:click="edit({{ $announcement->id }})">
                        Düzenle
                    </flux:button>

                    <flux:button size="sm" variant="ghost" wire:click="toggle({{ $announcement->id }})">
                        {{ $announcement->is_active ? 'Yayından kaldır' : 'Yayına al' }}
                    </flux:button>
                </div>
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 py-12 text-center dark:border-zinc-600">
            <flux:text>Henüz duyuru yok.</flux:text>
        </div>
    @endforelse

    <flux:modal name="announcement-form" class="md:w-[32rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Duyuruyu düzenle' : 'Yeni duyuru' }}</flux:heading>

            <flux:input wire:model="title" label="Başlık" placeholder="Merkez yarın kapalı" />

            <flux:textarea wire:model="body" label="Metin" rows="4"
                placeholder="Bakım çalışması nedeniyle 25 Ekim günü merkez kapalı olacaktır." />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="startsAt" type="datetime-local" label="Yayın başlangıcı" />
                <flux:input wire:model="endsAt" type="datetime-local" label="Yayın bitişi" />
            </div>

            <flux:text class="-mt-2 text-sm">
                Tarihler boş bırakılabilir: başlangıç yoksa hemen yayınlanır,
                bitiş yoksa elle kaldırılana kadar kalır.
            </flux:text>

            <flux:checkbox wire:model="isActive" label="Yayında" />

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
