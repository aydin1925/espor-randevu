<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Takvim</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Randevu kabulü, haftalık çalışma saatleri ve kapanışlar. Burada
            çizilen sınır, öğrencinin randevu ekranında hangi saatleri
            göreceğini belirler.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- ---------- ana salter ----------
         Ekranin en ustunde, cunku diger iki bolumun hepsini gecersiz
         kilan tek sey bu. Kapaliyken saatleri duzenlemek anlamsiz degil
         (hazirlik yapilabilir) ama once bunun goruluyor olmasi gerek. --}}
    @can('center.toggle')
        <div @class(['panel', 'panel--shut' => ! $centerOpen])>
            <div class="panel__head">
                <h2 class="panel__title">Randevu kabulü</h2>
                <span class="panel__note">Tarihsiz, tek tıkla geri alınır</span>
            </div>

            <div class="sw">
                <div class="sw__state">
                    <span @class(['sw__dot', 'sw__dot--off' => ! $centerOpen]) aria-hidden="true"></span>

                    <div class="sw__text">
                        <div class="sw__now">
                            {{ $centerOpen ? 'Randevu alınıyor' : 'Randevu alınmıyor' }}
                        </div>

                        <p class="sw__why">
                            @if ($centerOpen)
                                Öğrenciler aşağıdaki çalışma saatleri içinde talep gönderebiliyor.
                            @else
                                Randevu ekranı kapalı görünüyor, yeni talep gönderilemiyor.
                                <b>Onaylanmış randevular iptal edilmedi</b> — onları kaldırmak
                                için kapanış ekle, öğrenciye sebebiyle mail gitsin.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($centerOpen)
                    <button
                        type="button"
                        class="btn-no"
                        wire:click="closeCenter"
                        wire:confirm="Merkezi randevuya kapatıyorsun. Yeni talep gelmeyecek, onaylanmış randevular iptal edilmeyecek. Devam edilsin mi?"
                    >
                        Randevuyu kapat
                    </button>
                @else
                    <button type="button" class="btn-ok" wire:click="openCenter">
                        Randevuyu aç
                    </button>
                @endif
            </div>
        </div>
    @endcan

    {{-- ---------- haftalik calisma saatleri ---------- --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Haftalık çalışma saatleri</h2>
            <span class="panel__note">Merkez 24 saat açıksa 0 – 24 bırak</span>
        </div>

        <div class="panel__body">
            <div class="wk">
                @foreach ($weekdays as $weekday => $label)
                    @php
                        $isClosed = (bool) ($hours[$weekday]['is_closed'] ?? false);
                        $opens = (int) ($hours[$weekday]['opens_hour'] ?? 0);
                        $closes = (int) ($hours[$weekday]['closes_hour'] ?? 0);
                        $span = max(0, $closes - $opens);
                    @endphp

                    <div @class(['wk__row', 'wk__row--off' => $isClosed]) wire:key="wk-{{ $weekday }}">
                        <div class="wk__day">{{ $label }}</div>

                        <flux:checkbox wire:model.live="hours.{{ $weekday }}.is_closed" label="Kapalı" />

                        {{-- 24 saatlik serit: yedi satiri okumadan haftanin
                             bicimi goruluyor. Secimler .live, yoksa serit
                             kaydedilene kadar eski araligi gosterirdi. --}}
                        <div class="wk__bar" aria-hidden="true">
                            @if (! $isClosed && $span > 0)
                                <i style="left: {{ $opens / 24 * 100 }}%; width: {{ $span / 24 * 100 }}%"></i>
                            @endif
                        </div>

                        @if ($isClosed)
                            <div class="wk__shut">Bu gün randevuya kapalı</div>
                        @else
                            <div class="wk__sel">
                                <flux:select wire:model.live="hours.{{ $weekday }}.opens_hour" class="w-24"
                                             aria-label="{{ $label }} açılış saati">
                                    @for ($h = 0; $h <= 23; $h++)
                                        <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</flux:select.option>
                                    @endfor
                                </flux:select>

                                <span class="wk__dash">–</span>

                                <flux:select wire:model.live="hours.{{ $weekday }}.closes_hour" class="w-24"
                                             aria-label="{{ $label }} kapanış saati">
                                    @for ($h = 1; $h <= 24; $h++)
                                        <flux:select.option value="{{ $h }}">{{ sprintf('%02d:00', $h % 24) }}</flux:select.option>
                                    @endfor
                                </flux:select>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="panel__foot">
            <span class="panel__state">Değişiklik kaydedilene kadar öğrenci tarafında eski saatler geçerli.</span>
            <button type="button" class="go" wire:click="saveHours">Çalışma saatlerini kaydet</button>
        </div>
    </div>

    {{-- ---------- yeni kapanis ---------- --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Kapanış ekle</h2>
            <span class="panel__note">Tatil, sınav haftası, turnuva veya tek cihazın bakımı</span>
        </div>

        <div class="fieldrow fieldrow--two">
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

            <div class="fieldrow__wide">
                <flux:checkbox wire:model.live="blockWholeDay" label="Gün boyu" />
            </div>

            @if (! $blockWholeDay)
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
            @endif
        </div>

        <div class="panel__foot">
            <span class="panel__state">Aralıkta onaylı randevu varsa önce uyarılırsın.</span>
            <button type="button" class="go" wire:click="prepareBlock">Kapanış ekle</button>
        </div>
    </div>

    {{-- ---------- mevcut kapanislar ---------- --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Kapanışlar</h2>
            <span class="panel__note">{{ $blocks->count() }} kayıt</span>
        </div>

        @forelse ($blocks as $block)
            <div class="blk" wire:key="blk-{{ $block->id }}">
                <div class="blk__who">
                    <div class="blk__when">
                        {{ $block->starts_on->format('d.m.Y') }}
                        @if ($block->starts_on->ne($block->ends_on))
                            – {{ $block->ends_on->format('d.m.Y') }}
                        @endif

                        @if (! $block->isWholeDay())
                            <span>{{ sprintf('%02d:00', $block->starts_hour) }} – {{ sprintf('%02d:00', $block->ends_hour % 24) }}</span>
                        @else
                            <span>gün boyu</span>
                        @endif
                    </div>

                    <div class="blk__why">
                        {{ $block->reason }}
                        · {{ $block->device?->code ?? 'Tüm merkez' }}
                        @if ($block->createdBy)
                            · {{ $block->createdBy->name }}
                        @endif
                    </div>
                </div>

                <button
                    type="button"
                    class="btn-no"
                    wire:click="deleteBlock({{ $block->id }})"
                    wire:confirm="Bu kapanışı kaldırmak istediğine emin misin? İptal edilen randevular geri gelmez."
                >
                    Kaldır
                </button>
            </div>
        @empty
            <div class="panel__body">
                <p class="panel__state">Tanımlı kapanış yok.</p>
            </div>
        @endforelse
    </div>

    {{-- ---------- cakisma onayi ---------- --}}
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
                    <li class="rounded-lg border border-zinc-200 px-3 py-2 dark:border-zinc-700">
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
