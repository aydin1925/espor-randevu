{{--
    Kapinin lacivert yani. Yedi auth ekraninda da ayni.

    Burada bir "ilham sozu" degil merkezin kendi bilgisi var:
    bugun acik mi, hangi saatler arasi, kac makine. Kapidaki
    ogrencinin ilk sorusu bu.

    Iki sorgu: haftalik kural satiri + cihaz sayimi. Onbellege
    almadik, cunku CACHE_STORE=database - onbellek de bir sorgu,
    kazanc yok. rescue() eksik tablo/veri durumunda sessizce null
    donduruyor; giris ekrani veri yuzunden patlamamali.
--}}
@php
    $today = rescue(function () {
        $rule = \App\Models\OpeningHour::forWeekday(now()->dayOfWeek);

        $counts = \App\Models\Device::query()
            ->bookable()
            ->selectRaw('type, count(*) as n')
            ->groupBy('type')
            ->pluck('n', 'type');

        return [
            'open' => (bool) $rule && ! $rule->is_closed
                && $rule->opens_hour !== null && $rule->closes_hour !== null,
            'opens' => $rule?->opens_hour,
            'closes' => $rule?->closes_hour,
            'pc' => (int) ($counts['pc'] ?? 0),
            'console' => (int) ($counts['console'] ?? 0),
        ];
    }, null, false);
@endphp

<div class="au__brand">
    <a href="{{ route('home') }}" class="au__lock" wire:navigate>
        <span class="au__mark">
            <x-app-logo-icon />
        </span>
        <span class="au__name">
            {{ config('app.name') }}
            <span>Harran Üniversitesi · Şanlıurfa</span>
        </span>
    </a>

    <p class="au__say">Merkezdeki bilgisayar ve konsol saatlerini buradan alıyorsun.</p>

    @if ($today)
        <div class="au__now">
            <span class="au__nowk">Bugün</span>

            @if ($today['open'] && $today['opens'] === 0 && $today['closes'] === 24)
                {{-- 0–24 araligi "00.00 – 24.00" diye yazilinca bir
                     saat araligi gibi okunuyor; soylenen sey bu. --}}
                <strong class="au__nowv">Tüm gün açık</strong>
            @elseif ($today['open'])
                <strong class="au__nowv">
                    {{ sprintf('%02d.00 – %02d.00', $today['opens'], $today['closes']) }}
                </strong>
            @else
                <strong class="au__nowv">Kapalı</strong>
            @endif

            @if ($today['pc'] || $today['console'])
                <span class="au__nowd">
                    {{ collect([
                        $today['pc'] ? $today['pc'].' bilgisayar' : null,
                        $today['console'] ? $today['console'].' PlayStation' : null,
                    ])->filter()->implode(' · ') }}
                </span>
            @endif
        </div>
    @endif
</div>
