@php
    use Carbon\CarbonImmutable;

    $me = auth()->user();

    // Akordeonda acilista hangi kart acik gelsin: ilk EKSIK kisi.
    // Hepsi tamamsa hicbiri acilmasin, liste ozet gibi dursun.
    $firstIncomplete = -1;

    foreach ($people as $i => $person) {
        $done = true;

        foreach (['first_name', 'last_name', 'phone'] as $field) {
            if (trim((string) ($person[$field] ?? '')) === '') {
                $done = false;
                break;
            }
        }

        if (! $done) {
            $firstIncomplete = $i;
            break;
        }
    }

    $selStart = $summary ? $summary['starts'] : null;
    $selEnd = $summary ? $summary['ends'] : null;
    $multiHour = $summary && $summary['hours'] > 1;
    $deviceWord = $deviceType === 'pc' ? 'bilgisayar' : 'konsol';

    // Son saat dahil degil (endsAt dislayici), o yuzden bir saniye
    // geri gidip bakiyoruz: 23.00-00.00 ayni gun, 23.00-02.00 degil.
    $crossesMidnight = $summary && ! $summary['starts']->isSameDay($summary['ends']->subSecond());
@endphp

<div class="esp esp--cq flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Randevu al</h1>
        <p class="mt-1 max-w-xl text-sm text-zinc-600 dark:text-zinc-400">
            Cihazını seç, kaç kişi geleceğini söyle, sonra günün üzerinden saatini işaretle.
        </p>
    </div>

    <x-announcement-list :announcements="$announcements" />

    @if ($successMessage)
        <flux:callout variant="success" icon="check-circle" :heading="$successMessage" />
    @endif

    @if ($errorMessage)
        <flux:callout variant="danger" icon="exclamation-triangle" :heading="$errorMessage" />
    @endif

    {{-- Ana salter kapali. Form asagida duruyor ama saat tahtasi bos
         kalacak, cunku kapali bir merkezde acik saat yok. Sebebi tepede
         yaziyor; yoksa ogrenci bos tahtaya bakip hata sanir. --}}
    @unless ($centerOpen)
        <flux:callout
            variant="warning"
            icon="lock-closed"
            heading="Merkez şu anda randevuya kapalı"
        >
            Yeni randevu talebi alınmıyor. Merkez yeniden açıldığında buradan
            randevu alabilirsin. Onaylanmış bir randevun varsa iptal edilmedi,
            “Randevularım” sayfasında duruyor.
        </flux:callout>
    @endunless

    <div class="cols">
        <div class="cols__main flex flex-col gap-8">

            {{-- 1. adim: cihaz + kisi --}}
            <div class="sec">
                <div class="sec__head">
                    <span class="sec__n">1</span>
                    <h2 class="sec__t">Cihaz ve kişi</h2>
                </div>

                <div class="setup">
                    {{-- Tur dugmeleri envanterden geliyor ($availableTypes),
                         elle yazilmis bir listeden degil: randevuya acik
                         konsol yoksa PlayStation secenegi hic cikmiyor.
                         Onceden sabit yaziliydi ve tek konsol pasif
                         olsa bile ogrenci dugmeyi gorup bos bir
                         takvimle karsilasiyordu. --}}
                    @php
                        $typeMeta = [
                            'pc' => ['Bilgisayar', 'computer-desktop', 'istasyon'],
                            'console' => ['PlayStation', 'puzzle-piece', 'konsol'],
                        ];
                    @endphp

                    @if (filled($availableTypes))
                        <div class="devices">
                            @foreach ($availableTypes as $value => $adet)
                                @php [$label, $icon, $birim] = $typeMeta[$value] ?? [$value, 'computer-desktop', 'adet']; @endphp

                                <button
                                    type="button"
                                    class="device"
                                    aria-label="{{ $label }} seç"
                                    aria-pressed="{{ $deviceType === $value ? 'true' : 'false' }}"
                                    wire:click="$set('deviceType', '{{ $value }}')"
                                >
                                    <span class="device__icon"><flux:icon :name="$icon" class="size-[22px]" /></span>
                                    <span>
                                        <span class="device__name">{{ $label }}</span>
                                        <span class="device__meta">{{ $adet }} {{ $birim }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <flux:callout
                            variant="warning"
                            icon="exclamation-triangle"
                            heading="Şu anda randevuya açık cihaz yok"
                        >
                            Merkezdeki cihazların tamamı bakımda veya pasif durumda.
                            Durum düzeldiğinde bu sayfadan randevu alabilirsin.
                        </flux:callout>
                    @endif

                    <div class="people">
                        <span class="people__label">Kişi</span>

                        <div class="stepper">
                            <button
                                type="button"
                                aria-label="Kişi sayısını azalt"
                                wire:click="$set('personCount', {{ max(1, $personCount - 1) }})"
                                @disabled($personCount <= 1)
                            >
                                <flux:icon name="minus" class="size-4" />
                            </button>

                            <span class="stepper__val" aria-live="polite">{{ $personCount }} kişi</span>

                            <button
                                type="button"
                                aria-label="Kişi sayısını artır"
                                wire:click="$set('personCount', {{ min(10, $personCount + 1) }})"
                                @disabled($personCount >= 10)
                            >
                                <flux:icon name="plus" class="size-4" />
                            </button>
                        </div>

                        <p class="people__need">
                            <b>{{ $requiredDevices }} {{ $deviceWord }}</b> gerekiyor
                        </p>
                    </div>
                </div>
            </div>

            {{-- 2. adim: gun ve saat.

                 Gun seridi, tarih satiri ve saat kutulari TEK yuzeyde
                 (.board). Kutudaki pimlerin her biri bir cihaz; izgara
                 cukur bir zeminde durdugu icin kutular nesne gibi
                 okunuyor, gecmis saatler o zemine gomuluyor. --}}
            <div class="sec">
                <div class="sec__head">
                    <span class="sec__n">2</span>
                    <h2 class="sec__t">Gün ve saat</h2>
                    <span class="sec__hint">Başlangıca, sonra bitişe dokun</span>
                </div>

                <div class="board">
                    <div class="board__days">
                        <div class="days" role="group" aria-label="Gün seç">
                            @foreach ($days as $day)
                                <button
                                    type="button"
                                    class="day"
                                    wire:key="day-{{ $day['date'] }}"
                                    wire:click="selectDay('{{ $day['date'] }}')"
                                    aria-pressed="{{ $day['selected'] ? 'true' : 'false' }}"
                                    aria-label="{{ $day['aria'] }}"
                                >
                                    <span @class(['day__dow', 'day__dow--mark' => $day['marked']])>{{ $day['top'] }}</span>
                                    <span class="day__num">{{ $day['num'] }}</span>
                                    <span @class([
                                        'day__bar',
                                        'day__bar--tight' => $day['level'] === 'tight',
                                        'day__bar--full' => $day['level'] === 'full',
                                        'day__bar--closed' => $day['level'] === 'closed',
                                    ])></span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="board__bar">
                        <span class="board__date">
                            {{ CarbonImmutable::parse($date)->translatedFormat('d F Y, l') }}
                        </span>

                        <div class="legend">
                            <span><i class="bg-emerald-600"></i> Bol</span>
                            <span><i class="bg-amber-600"></i> Azalıyor</span>
                            <span><i class="bg-red-700"></i> Dolu</span>
                        </div>
                    </div>

                    @php $dividerShown = false; @endphp

                    <div class="hrs">
                        @foreach ($tiles as $tile)
                            @if ($tile['isNextDay'] && ! $dividerShown)
                                @php $dividerShown = true; @endphp
                                <div class="hrs__break">
                                    {{ CarbonImmutable::parse($tile['date'])->translatedFormat('d F, l') }} — ertesi gün
                                </div>
                            @endif

                            @php
                                $at = CarbonImmutable::parse($tile['date'])->setTime($tile['hour'], 0);
                                $isStart = $multiHour && $tile['selected'] && $at->equalTo($selStart);
                                $isEnd = $multiHour && $tile['selected'] && $at->addHour()->equalTo($selEnd);
                                $free = $tile['free'];
                            @endphp

                            <button
                                type="button"
                                @class([
                                    'hr',
                                    'hr--tight' => $free > 0 && $free < $requiredDevices + 2,
                                    'hr--full' => $free === 0,
                                ])
                                wire:key="slot-{{ $tile['key'] }}"
                                wire:click="selectHour('{{ $tile['date'] }}', {{ $tile['hour'] }})"
                                @disabled(! $tile['selectable'])
                                aria-pressed="{{ $tile['selected'] ? 'true' : 'false' }}"
                                aria-label="{{ CarbonImmutable::parse($tile['date'])->translatedFormat('d F') }} {{ $tile['label'] }} · {{ $tile['busy'] }}/{{ $tile['total'] }} dolu{{ $tile['selectable'] ? '' : ' (seçilemez)' }}"
                            >
                                @if ($isStart)
                                    <span class="hr__edge">Baş</span>
                                @elseif ($isEnd)
                                    <span class="hr__edge">Bit</span>
                                @endif

                                <span class="hr__top">
                                    <span class="hr__h">{{ $tile['from'] }}<span class="hr__h2">–{{ $tile['to'] }}</span></span>
                                    @if ($tile['isNow'])
                                        <span class="hr__now" title="şu an"></span>
                                    @endif
                                </span>

                                {{-- Her pim BIR cihaz: 10 bilgisayar -> 10 bolme.
                                     Yuzde cubugu her yerde olabilir, bu yalnizca
                                     burada olabilir. --}}
                                <span class="hr__pips" aria-hidden="true">
                                    @for ($i = 0; $i < $tile['total']; $i++)
                                        <i @class(['on' => $i < $tile['busy']])></i>
                                    @endfor
                                </span>

                                <span class="hr__c">{{ $tile['busy'] }}/{{ $tile['total'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($tiles === [])
                        <p class="px-4 py-6 text-center text-sm text-zinc-600 dark:text-zinc-400">
                            Bu gün için randevuya açık saat yok.
                        </p>
                    @endif
                </div>

                @if ($tiles !== [])
                    <p class="text-xs leading-relaxed text-zinc-500 dark:text-zinc-500">
                        Kutudaki küçük bölmelerin her biri bir cihaz; dolu olanlar o saatte
                        kullanılıyor demektir. Altındaki sayı dolu/toplam. Yeterli boş cihazı
                        olmayan saatler kapalı görünür.
                    </p>
                @endif
            </div>

            {{-- 3. adim: yanindakiler. Akordeon Alpine ile; acip kapamak icin
                 sunucuya gitmeye gerek yok. Alanlar .blur ile kaydediliyor,
                 her harfte istek atilmiyor. --}}
            @if ($personCount > 1)
                <div class="sec" x-data="{ open: {{ $firstIncomplete }} }">
                    <div class="sec__head">
                        <span class="sec__n">3</span>
                        <h2 class="sec__t">Yanındakiler</h2>
                        <span class="sec__hint">
                            {{ collect($people)->filter(fn ($p) => trim((string) ($p['first_name'] ?? '')) !== ''
                                && trim((string) ($p['last_name'] ?? '')) !== ''
                                && trim((string) ($p['phone'] ?? '')) !== '')->count() }}/{{ count($people) }} tamam
                        </span>
                    </div>

                    <div class="group">
                        {{-- Ilk kart kullanicinin kendisi: bilgiler profilden geliyor,
                             tekrar yazilmiyor. --}}
                        <div class="person person--self">
                            <div class="person__head">
                                <span class="person__no">1</span>
                                <span class="person__id">
                                    <span class="person__name">{{ $me->name }}</span>
                                    <span class="person__sub">{{ collect([$me->department, $me->student_no])->filter()->implode(' · ') }}</span>
                                </span>
                                <span class="person__flag person__flag--quiet">Sen · profilinden</span>
                            </div>
                        </div>

                        @foreach ($people as $index => $person)
                            @php
                                $full = trim(($person['first_name'] ?? '').' '.($person['last_name'] ?? ''));
                                $done = trim((string) ($person['first_name'] ?? '')) !== ''
                                    && trim((string) ($person['last_name'] ?? '')) !== ''
                                    && trim((string) ($person['phone'] ?? '')) !== '';
                            @endphp

                            <div class="person" wire:key="person-{{ $index }}" :class="open === {{ $index }} && 'person--open'">
                                <button
                                    type="button"
                                    class="person__head"
                                    :aria-expanded="open === {{ $index }} ? 'true' : 'false'"
                                    aria-controls="person-panel-{{ $index }}"
                                    @click="open = open === {{ $index }} ? -1 : {{ $index }}"
                                >
                                    <span class="person__no">{{ $index + 2 }}</span>
                                    <span class="person__id">
                                        <span class="person__name">{{ $full !== '' ? $full : ($index + 2).'. kişi' }}</span>
                                        <span class="person__sub">
                                            {{ collect([$person['department'] ?? null, $person['student_no'] ?? null])->filter()->implode(' · ') ?: 'Bilgileri gir' }}
                                        </span>
                                    </span>
                                    <span @class(['person__flag', 'person__flag--ok' => $done])>{{ $done ? 'Tamam' : 'Eksik' }}</span>
                                    <svg class="person__chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                                </button>

                                <div class="person__panel" id="person-panel-{{ $index }}">
                                    <div class="person__panelin">
                                        <div class="fields">
                                            @foreach ([
                                                ['first_name', 'Ad', 'Mehmet', false],
                                                ['last_name', 'Soyad', 'Yıldız', false],
                                                ['department', 'Bölüm', 'Bilgisayar Mühendisliği', false],
                                                ['student_no', 'Öğrenci no', '2101090045', false],
                                                ['phone', 'Telefon', '05xx xxx xx xx', true],
                                            ] as [$key, $label, $placeholder, $wide])
                                                <div @class(['field', 'field--wide' => $wide])>
                                                    <label for="p{{ $index }}{{ $key }}">{{ $label }}</label>
                                                    <input
                                                        id="p{{ $index }}{{ $key }}"
                                                        type="text"
                                                        @if ($key === 'phone') inputmode="tel" @endif
                                                        placeholder="{{ $placeholder }}"
                                                        {{-- Livewire 4'te .blur yalnizca degerin NE ZAMAN yakalanacagini
                                                             soyler; sunucuya gitmesi icin .live de gerekir. Sadece .blur
                                                             yazilsaydi "Eksik/Tamam" rozeti ve gonder dugmesi bir sonraki
                                                             istege kadar eski halinde kalirdi. --}}
                                                        wire:model.live.blur="people.{{ $index }}.{{ $key }}"
                                                    >
                                                    @error("people.{$index}.{$key}")
                                                        <span class="field__error">{{ $message }}</span>
                                                    @enderror
                                                </div>
                                            @endforeach

                                            <div class="person__foot">
                                                <button
                                                    type="button"
                                                    class="btn-step"
                                                    @click="open = {{ $index + 1 < count($people) ? $index + 1 : -1 }}"
                                                >
                                                    {{ $index + 1 < count($people) ? 'Sonraki kişi' : 'Bitti' }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Not numarasiz: numara "bunu atlayamazsin" demek, bu ise
                 istege bagli. --}}
            <div class="sec">
                <div class="sec__head">
                    <h2 class="sec__t">Not</h2>
                    <span class="sec__hint">İsteğe bağlı</span>
                </div>

                <flux:textarea wire:model.blur="studentNote" rows="2" aria-label="Randevu notu"
                    placeholder="Eklemek istediğin bir şey varsa yaz" />
            </div>
        </div>

        {{-- Sag kolon: ne seciyorum / neyi onayliyorum / gonderiyorum,
             ucu tek panelde. Genis ekranda yapiskan, yani saat secerken
             ozet gozden kaybolmuyor. --}}
        <aside class="cols__side">
            <div class="side">
                <div class="side__head">
                    <span>Seçimin</span>

                    @if ($summary)
                        <button type="button" class="side__clear" wire:click="clearSelection">Temizle</button>
                    @endif
                </div>

                <div class="side__body">
                    @if ($summary)
                        <div class="side__range">
                            {{ $summary['starts']->format('H.i') }} – {{ $summary['ends']->format('H.i') }}
                        </div>

                        <div class="side__date">
                            {{ $summary['starts']->translatedFormat('d F, l') }}
                            @if ($crossesMidnight)
                                → {{ $summary['ends']->translatedFormat('d F') }}
                            @endif
                        </div>

                        <div class="facts">
                            <div class="fact">
                                <flux:icon name="clock" class="size-4" />
                                Süre <b>{{ $summary['hours'] }} saat</b>
                            </div>
                            <div class="fact">
                                <flux:icon :name="$deviceType === 'pc' ? 'computer-desktop' : 'puzzle-piece'" class="size-4" />
                                Cihaz <b>{{ $requiredDevices }} {{ $deviceWord }}</b>
                            </div>
                            <div class="fact">
                                <flux:icon name="user-group" class="size-4" />
                                Kişi <b>{{ $personCount }}</b>
                            </div>
                        </div>
                    @else
                        <div class="side__empty">
                            Henüz saat seçmedin. Gün şeridinden bir gün seç, sonra
                            başlangıç ve bitiş saatine dokun.
                        </div>
                    @endif

                    {{-- Kural onayi gonderim dugmesinin hemen ustunde: onaylanmadan
                         dugme acilmiyor, onaylanan surum randevuyla saklaniyor. --}}
                    <label class="rule" for="rulesAccepted">
                        <input
                            class="rule__box"
                            type="checkbox"
                            id="rulesAccepted"
                            wire:model.live="rulesAccepted"
                        >
                        <span class="rule__t">@include('partials.house-rules')</span>
                    </label>

                    <button type="button" class="go" wire:click="submit" @disabled($blocker !== null)>
                        <span wire:loading.remove wire:target="submit">Talebi gönder</span>
                        <span wire:loading wire:target="submit">Gönderiliyor…</span>
                    </button>

                    @if ($blocker)
                        <div class="go__todo">{{ $blocker }}</div>
                    @endif
                </div>
            </div>
        </aside>
    </div>
</div>
