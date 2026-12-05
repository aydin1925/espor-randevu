@props(['announcements'])

{{--
    Duyuru listesi. Hem ana sayfada hem randevu ekraninda kullaniliyor,
    ikisi de .esp kapsaminin icinde — stiller oradan geliyor.

    Eskiden her duyuru kehribar bir uyari kutusuydu. Uc sorun vardi:
    paletle catisiyordu, uc duyuru yan yana gelince sayfa alarm paneline
    donuyordu ve "bilgi" ile "uyari" ayrimi kayboluyordu. Simdi tek bir
    panel; duyurular onun icinde satir.
--}}
@if ($announcements->isNotEmpty())
    <div class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Duyurular</h2>
            <span class="panel__note">{{ $announcements->count() }} aktif</span>
        </div>

        @foreach ($announcements as $announcement)
            <div class="ann">
                <span class="ann__dot"></span>
                <div>
                    <div class="ann__t">{{ $announcement->title }}</div>
                    <p class="ann__b">{{ $announcement->body }}</p>
                </div>
            </div>
        @endforeach
    </div>
@endif
