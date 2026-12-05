<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    {{--
        Kapi: iki kolon. Sol pano merkeze ait, sag kolon ise yarayan
        taraf. Yedi auth ekrani (giris, kayit, sifre sifirlama, 2FA,
        e-posta dogrulama) bu kabugun icinden geciyor; ekranlar
        yalnizca form alanlarini veriyor.

        .esp sinifi --esp-* degiskenlerini aciyor; .au yerlesimi ve
        .go / .rule gibi hazir bilesenler bu yuzden calisiyor.
    --}}
    <body class="bg-white antialiased dark:bg-zinc-900">
        {{-- Izgara body'de DEGIL ayri bir sarmalayicida: @persist ile
             gelen toast blogu da body'nin cocugu, orada olsaydi
             grid'in ikinci satiri olup panoyu yukari sikistiriyordu. --}}
        <div class="esp au">
            <x-auth-brand />

            <main class="au__form">
                <div class="au__in">
                    {{ $slot }}
                </div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
