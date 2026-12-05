<div class="esp flex flex-col gap-6">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Duyurular</h1>
            <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
                Öğrencilere ana sayfada ve randevu ekranında gösterilir.
            </p>
        </div>

        <button type="button" class="btn-primary" wire:click="create">Yeni duyuru</button>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($announcements->isNotEmpty())
        {{-- Tek panel, satirlar. Onceden her duyuru ayri cerceveli bir
             kutuydu ve sayfa kutu yigini gibi duruyordu. Nokta yayinda
             olup olmadigini soyluyor; rozet yerine durum cumlesi alt
             satirda, cunku "25.10 tarihine kadar yayinda" bir rozete
             sigmiyor. --}}
        <div class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Tüm duyurular</h2>
                <span class="panel__note">{{ $announcements->count() }} kayıt</span>
            </div>

            @foreach ($announcements as $announcement)
                <div class="ann" wire:key="ann-{{ $announcement->id }}">
                    <span @class(['ann__dot', 'ann__dot--off' => ! $announcement->is_active])></span>

                    <div class="ann__body">
                        <div class="ann__head">
                            <span class="ann__t">{{ $announcement->title }}</span>

                            <div class="ann__act">
                                <button type="button" class="btn-quiet" wire:click="edit({{ $announcement->id }})">
                                    Düzenle
                                </button>

                                <button type="button" class="btn-quiet" wire:click="toggle({{ $announcement->id }})">
                                    {{ $announcement->is_active ? 'Yayından kaldır' : 'Yayına al' }}
                                </button>
                            </div>
                        </div>

                        <p class="ann__b">{{ $announcement->body }}</p>

                        <div class="ann__meta">
                            {{ $announcement->publishState() }}
                            · {{ $announcement->created_at->format('d.m.Y H:i') }}
                            @if ($announcement->createdBy)
                                · {{ $announcement->createdBy->name }}
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="empty">
            <flux:icon.megaphone />
            <b>Henüz duyuru yok</b>
            Merkez kapanacağında veya bir turnuva olduğunda buradan duyur.
        </div>
    @endif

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
