@php
    use App\Enums\ReservationStatus;

    $me = auth()->user();
    // Adin ilk parcasi: "Merhaba Ahmet Keser" degil "Merhaba Ahmet"
    $firstName = explode(' ', trim($me->name))[0];
@endphp

<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Merhaba {{ $firstName }}</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            {{ $isStaff ? 'Merkezin bugünkü durumu.' : 'HRÜ Espor Merkezi randevu sistemi.' }}
        </p>
    </div>

    @if ($isStaff)

        {{-- Yoneticinin bu ekrandaki tek isi bekleyen talepler; kahraman
             kart onlar varken cikiyor, yoksa ekrani bosuna doldurmuyor. --}}
        @if ($pendingCount > 0)
            <div class="hero">
                <div>
                    <div class="hero__k">Karar bekliyor</div>
                    <div class="hero__t">{{ $pendingCount }} talep</div>
                    <div class="hero__m">
                        Bekleyen talepler 12 saat içinde karara bağlanmazsa kendiliğinden düşer.
                    </div>
                </div>
                <div class="hero__act">
                    <a class="btn-onnavy btn-onnavy--gold" href="{{ route('panel.reservations.index') }}" wire:navigate>
                        Taleplere git
                    </a>
                </div>
            </div>
        @endif

        <div class="stats">
            <a class="stat" href="{{ route('panel.reservations.index') }}" wire:navigate>
                <div class="stat__k">Onay bekleyen</div>
                <div class="stat__v">{{ $pendingCount }}</div>
            </a>

            <div class="stat">
                <div class="stat__k">Bugün</div>
                <div class="stat__v">{{ $todayCount }}</div>
            </div>

            <a class="stat" href="{{ route('panel.devices.index') }}" wire:navigate>
                <div class="stat__k">Kullanım dışı cihaz</div>
                <div class="stat__v">{{ $unavailableDevices->count() }}</div>
                <div class="mt-1 text-xs text-zinc-500">
                    {{ $unavailableDevices->isNotEmpty()
                        ? $unavailableDevices->pluck('code')->implode(', ')
                        : 'hepsi aktif' }}
                </div>
            </a>
        </div>

    @else

        @unless ($profileComplete)
            <div class="todo">
                <div class="todo__t">
                    <b>Önce profilini tamamla</b>
                    Randevu alabilmek için bölüm, öğrenci numarası ve telefon
                    bilgilerin gerekiyor. Bir dakikalık iş.
                </div>
                <a class="btn-primary" href="{{ route('profile.complete') }}" wire:navigate>
                    Profili tamamla
                </a>
            </div>
        @endunless

        @if ($nextReservation)
            @php
                $approved = $nextReservation->status === ReservationStatus::Approved;
                $devices = $nextReservation->slots->pluck('device.code')->unique()->sort();
            @endphp

            <div class="hero">
                <div>
                    <div class="hero__k">Yaklaşan randevun</div>

                    <div class="hero__t">
                        {{ $nextReservation->starts_at->translatedFormat('d F l') }} ·
                        {{ $nextReservation->starts_at->format('H.i') }}–{{ $nextReservation->ends_at->format('H.i') }}
                    </div>

                    <div class="hero__m">
                        {{ $nextReservation->device_count }} {{ $nextReservation->device_type->label() }}
                        · {{ $nextReservation->person_count }} kişi
                        · {{ $nextReservation->hourCount() }} saat
                        @if ($devices->isNotEmpty())
                            · {{ $devices->implode(', ') }}
                        @endif
                        <br>
                        {{ $approved ? 'Onaylandı' : 'Onay bekliyor' }} ·
                        {{ $nextReservation->starts_at->diffForHumans() }} başlıyor
                    </div>
                </div>

                <div class="hero__act">
                    <a class="btn-onnavy" href="{{ route('reservations.index') }}" wire:navigate>
                        Randevularım
                    </a>
                </div>
            </div>
        @elseif ($profileComplete)
            <div class="hero">
                <div>
                    <div class="hero__k">Randevun yok</div>
                    <div class="hero__t">Merkez 24 saat açık</div>
                    <div class="hero__m">
                        10 bilgisayar ve 1 PlayStation 5. Cihazını seç, saatini
                        işaretle, talebini gönder.
                    </div>
                </div>
                <div class="hero__act">
                    <a class="btn-onnavy btn-onnavy--gold" href="{{ route('reservations.create') }}" wire:navigate>
                        Randevu al
                    </a>
                </div>
            </div>
        @endif

    @endif

    <x-announcement-list :announcements="$announcements" />
</div>
