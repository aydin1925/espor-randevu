<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Boş saatlerim</h1>
        <p class="mt-1 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
            Bu hafta hangi saatlerde merkezde olabileceğini işaretle. Çizelge
            yalnızca işaretlenen saatlerden oluşuyor; kimsenin müsait olmadığı
            saatte merkez randevuya kapalı kalıyor.
        </p>
    </div>

    @if ($message)
        <flux:callout variant="success" icon="check-circle" :heading="$message" />
    @endif

    {{-- ---------- kilit uyarisi ----------
         Kisi buraya kendi istegiyle gelmemis olabilir: middleware
         onu panelin herhangi bir yerinden buraya yonlendirdi.
         Neden burada oldugunu ve nasil cikacagini yazmayan bir
         engel, bozuk bir ekrandan ayirt edilemez. --}}
    @if ($locked)
        <flux:callout variant="warning" icon="lock-closed"
            heading="Önce gelecek haftanın boş saatlerini bildir">
            Çizelge pazar akşamı kuruluyor ve yalnızca bildirilen saatlerden
            oluşuyor; kimsenin müsait olmadığı saatte merkez randevuya kapalı
            kalıyor. Cevabını alana kadar paneldeki diğer ekranlar kapalı.
            Bu hafta hiç gelemeyeceksen aşağıdaki ikinci düğmeye bas — o da
            geçerli bir cevap.
        </flux:callout>
    @endif

    {{-- ---------- hafta secici ---------- --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">{{ $week->label() }}</h2>
            <span class="panel__note">{{ $week->status->label() }}</span>
        </div>

        {{-- Kilitliyken gezinme yok: baska bir haftayi kaydedip
             "doldurdum" sanmak mumkun olmamali. --}}
        <div class="wknav">
            @unless ($locked)
                {{-- Etiketler kisa: ustteki baslik zaten hangi haftaya
                     bakildigini yaziyor, "hafta" kelimesi tekrar. Cizelge
                     ekranindaki gezinmeyle de ayni sozler. --}}
                <button type="button" class="btn-quiet" wire:click="goToWeek(-1)">← Önceki</button>
            @endunless

            <span class="wknav__mid">{{ $total }} saat işaretli</span>

            @unless ($locked)
                <button type="button" class="btn-quiet" wire:click="goToWeek(1)">Sonraki →</button>
            @endunless
        </div>
    </div>

    @unless ($editable)
        <flux:callout variant="warning" icon="lock-closed" heading="Bu haftanın çizelgesi yayınlandı">
            Yayınlanmış bir haftanın boş saatleri değiştirilemez — çizelge ona göre
            kuruldu ve herkes planını buna göre yaptı. Bir saate gelemeyecek olursan
            çizelge ekranından takas teklif et.
        </flux:callout>
    @endunless

    {{-- ---------- gun gun saat secimi ----------
         Satir = gun, icinde saat cipleri. Yedi sutunlu bir izgara
         24 sutun demek olurdu ve 375px'te okunmazdi; cipler dar
         ekranda kendiliginden alt satira geciyor. --}}
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Hafta</h2>
            <span class="panel__note">Gün adına basınca o günün tamamı seçilir</span>
        </div>

        <div class="avail">
            @foreach ($days as $day)
                <div @class(['avail__day', 'avail__day--past' => $day['past']]) wire:key="d-{{ $day['date'] }}">
                    <div class="avail__head">
                        <button
                            type="button"
                            class="avail__name"
                            wire:click="toggleDay('{{ $day['date'] }}')"
                            @disabled(! $editable || $day['hours'] === [])
                        >
                            {{ $day['name'] }}
                            <span>{{ $day['num'] }}</span>
                        </button>

                        @if ($day['picked'] > 0)
                            <span class="avail__count">{{ $day['picked'] }} saat</span>
                        @endif
                    </div>

                    @if ($day['hours'] === [])
                        <p class="avail__shut">Merkez bu gün kapalı</p>
                    @else
                        <div class="avail__hours">
                            @foreach ($day['hours'] as $hour)
                                @php $on = isset($selected[$day['date'].' '.$hour]); @endphp

                                <button
                                    type="button"
                                    @class(['hchip', 'hchip--on' => $on])
                                    aria-pressed="{{ $on ? 'true' : 'false' }}"
                                    aria-label="{{ $day['name'] }} {{ sprintf('%02d:00', $hour) }}"
                                    wire:click="toggle('{{ $day['date'] }}', {{ $hour }})"
                                    @disabled(! $editable)
                                >{{ sprintf('%02d', $hour) }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($editable)
            <div class="panel__foot">
                <span class="panel__state">
                    Ders programın yoğunsa az saat işaretlemen sorun değil — çizelge
                    yükü kendi arasında dengeliyor.
                </span>

                <div class="flex flex-wrap gap-2">
                    {{-- Sifir saat de bir cevap. Ayri bir dugme, cunku
                         hicbir sey isaretlemeden "Kaydet"e basmak ile
                         formu hic acmamak kullanici gozunde ayni seye
                         benziyor; biri bilincli bir beyan, digeri degil. --}}
                    <button
                        type="button"
                        class="btn-quiet"
                        wire:click="saveNone"
                        wire:confirm="Bu hafta hiç nöbet almayacaksın ve işaretlediğin saatler silinecek. Emin misin?"
                    >Bu hafta hiç müsait değilim</button>

                    <button type="button" class="go" wire:click="save">Kaydet</button>
                </div>
            </div>
        @endif
    </div>
</div>
