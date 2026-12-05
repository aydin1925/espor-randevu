<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Sistem ayarları</h1>
        <p class="mt-1 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
            Randevu kuralları ve iletişim bilgileri. Buradaki sayılar randevu
            ekranının davranışını belirler; kaydedildiği anda geçerli olur.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    {{-- Merkezi kapatmak icin buraya gelen kisi bos arasin diye:
         salter Takvim'de, cunku onu moderator de cevirebiliyor. --}}
    <flux:callout icon="information-circle" heading="Merkezi randevuya kapatmak burada değil">
        {{-- Tek cocuk dugum: callout govdesi cocuklarini alt alta diziyor,
             uc parca halinde yazilinca baglanti kendi satirina dusuyordu. --}}
        <span>
            Randevu kabulünü açıp kapatan şalter
            <a href="{{ route('panel.calendar.index') }}" wire:navigate class="underline underline-offset-2">Takvim</a>
            ekranında, çalışma saatlerinin üstünde.
        </span>
    </flux:callout>

    @foreach ($groups as $group => $block)
        <div class="panel" wire:key="grp-{{ $group }}">
            <div class="panel__head">
                <h2 class="panel__title">{{ $block['title'] }}</h2>
                <span class="panel__note">{{ $block['note'] }}</span>
            </div>

            <div class="cfg">
                @foreach ($block['items'] as $item)
                    @php $hata = $errors->first('values.'.$item['key']); @endphp

                    <div class="cfg__row" wire:key="set-{{ $item['key'] }}">
                        <div>
                            <label class="cfg__label" for="f-{{ $item['key'] }}">
                                {{ $item['label'] }}
                            </label>

                            @if ($item['hint'] !== '')
                                <p class="cfg__hint">{{ $item['hint'] }}</p>
                            @endif

                            @if ($hata !== '')
                                <p class="cfg__err">{{ $hata }}</p>
                            @endif
                        </div>

                        {{-- Sayisal ayarlar number, digerleri text. Tip
                             settings tablosundaki 'type' kolonundan geliyor;
                             blade'de anahtar adina gore karar verilmiyor. --}}
                        <flux:input
                            id="f-{{ $item['key'] }}"
                            :type="$item['numeric'] ? 'number' : 'text'"
                            wire:model="values.{{ $item['key'] }}"
                            :invalid="$hata !== ''"
                        />
                    </div>
                @endforeach
            </div>

            @if ($loop->last)
                <div class="panel__foot">
                    <span class="panel__state">
                        Tek düğme iki bölümü birlikte kaydeder. Kimin neyi
                        değiştirdiği işlem kaydına yazılır.
                    </span>

                    <button type="button" class="go" wire:click="save">Ayarları kaydet</button>
                </div>
            @endif
        </div>
    @endforeach
</div>
