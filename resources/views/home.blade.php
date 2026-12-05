{{--
    Ana alan adinin yer tutucusu.

    Bu sayfa ileride kulup tanitimi, turnuvalar, etkinlikler, duyurular
    ve yonetim ekibi sayfalarina ev sahipligi yapacak. Simdilik tek isi
    var: fabrika cikisi Laravel ekraninin yerini almak ve gelen kisiyi
    randevu sistemine yollamak.

    Neden panel ya da auth kabugunu kullanmiyor: ikisi de giris yapmis
    (ya da yapmak uzere olan) kullanici icin kurulmus kabuklar. Burasi
    kamuya acik yuzun koku; kendi kabugunu tasimasi, tanitim sayfalari
    eklenirken o kabugun buyumesini saglar.

    Zemin lacivert, cunku kamuya acik yuz projede zaten lacivert: auth
    ekranlarinin sol panosu da ("kapinin lacivert yani") ayni zemin.
    Gold yalnizca ISARET olarak duruyor - basligin altindaki ince cizgi
    ve birincil dugme. Acik zeminde metin rengi olarak kullanilmiyor
    kurali burada da gecerli; lacivert uzerinde kontrasti yeterli.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>

    <body class="esp land">
        <main class="land__in">
            <a href="{{ route('home') }}" class="land__lock">
                <span class="au__mark">
                    <x-app-logo-icon />
                </span>
                <span class="land__name">
                    {{ config('app.name') }}
                    <span>Harran Üniversitesi · Şanlıurfa</span>
                </span>
            </a>

            <h1 class="land__t">
                Merkezin saatleri<br>randevuyla ayrılıyor.
            </h1>

            <p class="land__m">
                Merkezdeki bilgisayar ve PlayStation saatlerini öğrenciler
                randevu sistemi üzerinden alıyor.
            </p>

            {{-- Alt alan adi (randevu.hruespor.com) acildiginda degisecek
                 tek yer burasi: baglanti o adrese doner. --}}
            <div class="land__act">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-onnavy btn-onnavy--gold">
                        Randevu sistemine git
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn-onnavy btn-onnavy--gold">
                        Randevu sistemine git
                    </a>
                    <a href="{{ route('register') }}" class="btn-onnavy">
                        Hesap oluştur
                    </a>
                @endauth
            </div>

            <p class="land__soon">
                Kulüp tanıtımı, turnuvalar, etkinlikler ve duyurular
                bu adreste yayınlanacak.
            </p>
        </main>

        <x-contact-footer />
    </body>
</html>
