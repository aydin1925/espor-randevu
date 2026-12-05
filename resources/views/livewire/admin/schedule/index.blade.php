<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Haftalık çizelge</h1>
        <p class="mt-1 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
            Hangi saatte merkezi açmaktan kimin sorumlu olduğu. Sorumlusu
            olmayan saat öğrenciye randevuya kapalı görünür.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- ---------- gelen takas teklifleri ----------
         En ustte, cunku cevap bekleyen tek sey bu. --}}
    @if ($incoming->isNotEmpty())
        <div class="panel panel--wait">
            <div class="panel__head">
                <h2 class="panel__title">Sana gelen teklifler</h2>
                <span class="panel__note">{{ $incoming->count() }} teklif</span>
            </div>

            @foreach ($incoming as $req)
                <div class="swap" wire:key="in-{{ $req->id }}">
                    <div class="swap__b">
                        <div class="swap__who">{{ $req->requester?->name }}</div>
                        <div class="swap__text">
                            <b>{{ $req->assignment?->label() }}</b> saatini sana veriyor.
                            @if ($req->isSwap())
                                Karşılığında <b>{{ $req->targetAssignment?->label() }}</b> saatini alacak.
                            @else
                                Karşılığında senden saat istemiyor.
                            @endif
                        </div>
                    </div>

                    <div class="swap__act">
                        <button type="button" class="btn-ok" wire:click="acceptSwap({{ $req->id }})">Kabul et</button>
                        <button type="button" class="btn-no" wire:click="declineSwap({{ $req->id }})">Reddet</button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ---------- hafta ---------- --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">{{ $week->label() }}</h2>
            <span class="panel__note">{{ $week->status->label() }}</span>
        </div>

        <div class="wknav">
            <button type="button" class="btn-quiet" wire:click="goToWeek(-1)">← Önceki</button>
            <span class="wknav__mid">
                @if ($week->isPublished() && $week->published_at)
                    {{ $week->published_at->format('d.m.Y H:i') }} tarihinde yayınlandı
                @else
                    Henüz yayınlanmadı
                @endif
            </span>
            <button type="button" class="btn-quiet" wire:click="goToWeek(1)">Sonraki →</button>
        </div>

        @if ($canPublish && ! $week->isPublished())
            <div class="panel__body">
                @if ($silent->isNotEmpty())
                    <flux:callout variant="warning" icon="exclamation-triangle"
                        heading="{{ $silent->count() }} kişi henüz boş saat girmedi">
                        {{ $silent->pluck('name')->implode(', ') }} — çizelge onlarsız kurulur,
                        o saatler sahipsiz kalabilir.
                    </flux:callout>
                @endif
            </div>

            <div class="panel__foot">
                <span class="panel__state">
                    Üretmek mevcut taslağı siler ve baştan kurar. Yayınlamadan önce
                    aşağıdaki dağılıma bak.
                </span>

                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-quiet" wire:click="generate">Taslağı üret</button>

                    @if ($week->status === \App\Enums\WorkWeekStatus::Draft)
                        <button
                            type="button"
                            class="go"
                            wire:click="publish"
                            wire:confirm="Çizelge yayınlanacak: nöbetçilere bildirim gidecek ve sorumlusu olmayan saatler randevuya kapanacak. Devam edilsin mi?"
                        >Yayınla</button>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- ---------- izgara ----------
         Satir = saat, sutun = gun. Tersi de olurdu ama merkez 24 saate
         kadar acik olabiliyor; 24 sutun dar ekranda okunmuyor, 24 satir
         okunuyor. --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Çizelge</h2>
            <span class="panel__note">Kendi saatine tıklayınca takas açılır</span>
        </div>

        @if ($hours === [])
            <div class="panel__body">
                <p class="panel__state">Bu hafta merkez hiç açık değil, dağıtılacak saat yok.</p>
            </div>
        @else
            <div class="sched">
                <div class="sched__row sched__row--head">
                    <span class="sched__h"></span>
                    @foreach ($days as $day)
                        <span class="sched__d">{{ $day['short'] }}<b>{{ $day['num'] }}</b></span>
                    @endforeach
                </div>

                @foreach ($hours as $hour)
                    <div class="sched__row" wire:key="h-{{ $hour }}">
                        <span class="sched__h">{{ sprintf('%02d', $hour) }}</span>

                        @foreach ($days as $day)
                            @php
                                $who = $cells[$day['date']][$hour] ?? [];
                                $shut = ! in_array($hour, $day['open'], true);
                            @endphp

                            <span @class([
                                'sched__c',
                                'sched__c--shut' => $shut,
                                'sched__c--none' => ! $shut && $who === [],
                            ]) wire:key="c-{{ $day['date'] }}-{{ $hour }}">
                                @foreach ($who as $kisi)
                                    @if ($kisi['mine'] && $week->isPublished())
                                        <button
                                            type="button"
                                            class="who who--mine"
                                            wire:click="openSwap({{ $kisi['id'] }})"
                                            aria-label="{{ $kisi['name'] }} — takas et"
                                        >{{ $kisi['initials'] }}</button>
                                    @else
                                        <span @class(['who', 'who--mine' => $kisi['mine']])
                                              title="{{ $kisi['name'] }}">{{ $kisi['initials'] }}</span>
                                    @endif
                                @endforeach
                            </span>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- Her aciklama kendi kutusunda: renk orneginin
                 etiketinden ayri satira dusmemesi icin. --}}
            <div class="panel__body">
                <p class="sched__key">
                    <span class="sched__ki">
                        <span class="sched__kc sched__kc--shut"></span> merkez kapalı
                    </span>
                    <span class="sched__ki">
                        <span class="sched__kc sched__kc--none"></span> sorumlusu yok, randevuya kapalı
                    </span>
                </p>
            </div>
        @endif
    </div>

    {{-- ---------- benim nobetlerim ----------
         Izgaranin ALTINDA: once butun haftayi gorup sonra kendi
         satirina bakmak dogal sira. Gun basina tek satir, saatler
         dugme - saat saat listelenince yogun bir hafta yirmi ucu
         asiyor ve izgarayi ekranin disina itiyordu. --}}
    @if ($mineDays !== [])
        <div class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Senin nöbetlerin</h2>
                <span class="panel__note">{{ $mine->count() }} saat</span>
            </div>

            <div class="mine">
                @foreach ($mineDays as $gun)
                    <div class="mine__row" wire:key="my-{{ $loop->index }}">
                        <span class="mine__when">{{ $gun['label'] }}</span>

                        <div class="mine__h">
                            @foreach ($gun['shifts'] as $shift)
                                @if ($week->isPublished())
                                    <button
                                        type="button"
                                        class="hchip"
                                        wire:click="openSwap({{ $shift['id'] }})"
                                        wire:key="my-h-{{ $shift['id'] }}"
                                        aria-label="{{ sprintf('%02d:00', $shift['hour']) }} — devret veya takas et"
                                    >{{ sprintf('%02d:00', $shift['hour']) }}</button>
                                @else
                                    <span class="hchip" wire:key="my-h-{{ $shift['id'] }}">
                                        {{ sprintf('%02d:00', $shift['hour']) }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($week->isPublished())
                <div class="panel__foot">
                    <span class="panel__state">
                        Saatin üstüne tıklayınca devretme ve takas penceresi açılır.
                    </span>
                </div>
            @endif
        </div>
    @endif

    {{-- ---------- dagilim ---------- --}}
    @if ($load !== [])
        <div class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Dağılım</h2>
                <span class="panel__note">Kim kaç saat</span>
            </div>

            <div class="mine">
                @foreach ($load as $satir)
                    <div class="mine__row" wire:key="l-{{ $loop->index }}">
                        <span class="mine__when">{{ $satir['name'] }}</span>
                        <span class="mine__n">{{ $satir['hours'] }} saat</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- ---------- bekleyen tekliflerim ---------- --}}
    @if ($outgoing->isNotEmpty())
        <div class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Gönderdiğin teklifler</h2>
                <span class="panel__note">Cevap bekliyor</span>
            </div>

            @foreach ($outgoing as $req)
                <div class="swap" wire:key="out-{{ $req->id }}">
                    <div class="swap__b">
                        <div class="swap__who">{{ $req->targetUser?->name }}</div>
                        <div class="swap__text">{{ $req->assignment?->label() }}</div>
                    </div>

                    <div class="swap__act">
                        <button type="button" class="btn-quiet" wire:click="cancelSwap({{ $req->id }})">
                            Geri çek
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ---------- takas penceresi ---------- --}}
    <flux:modal name="swap" class="md:w-[30rem]">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Nöbeti devret veya takas et</flux:heading>
                <flux:text class="mt-2">
                    Karşı taraf kabul edene kadar çizelgede bir şey değişmez.
                    Takas merkezin açık saatlerini değiştirmez, yalnızca sorumlusunu.
                </flux:text>
            </div>

            <flux:select wire:model.live="swapTargetUserId" label="Kime">
                <flux:select.option value="">Seç</flux:select.option>
                @foreach ($swapOptions as $kisi)
                    <flux:select.option value="{{ $kisi['id'] }}">{{ $kisi['name'] }}</flux:select.option>
                @endforeach
            </flux:select>

            @php
                $secili = collect($swapOptions)->firstWhere('id', (int) $swapTargetUserId);
            @endphp

            @if ($secili && $secili['shifts'] !== [])
                <flux:select wire:model="swapTargetAssignmentId" label="Karşılığında alacağın saat">
                    <flux:select.option value="">Karşılık istemiyorum (devir)</flux:select.option>
                    @foreach ($secili['shifts'] as $vardiya)
                        <flux:select.option value="{{ $vardiya['id'] }}">{{ $vardiya['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
            @elseif ($secili)
                <flux:text>Bu kişinin bu hafta nöbeti yok, yalnızca devredebilirsin.</flux:text>
            @endif

            <div class="flex gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">Vazgeç</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" wire:click="sendSwap">Teklifi gönder</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
