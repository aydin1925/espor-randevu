<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tarayiciya gonderilen guvenlik basliklari.
 *
 * Bunlar sunucuyu degil KULLANICIYI korur: tarayiciya "bu sayfayi
 * cerceve icine alma", "dosya turunu tahmin etme" gibi talimatlar verir.
 *
 * Content-Security-Policy bilerek eklenmedi: Livewire ve Flux satir ici
 * stil/script kullaniyor, dikkatsiz bir CSP paneli calismaz hale getirir.
 * Ayri bir is olarak, tarayicida test edilerek eklenmeli.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Sunucunun soyledigi icerik turune uy, tahmin etme.
        // "Resim" diye yuklenen bir dosyanin script olarak calismasini onler.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Sayfa baska bir sitenin cercevesine alinamaz (clickjacking).
        $response->headers->set('X-Frame-Options', 'DENY');

        // Disari giden baglantilarda tam adresi sizdirma.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Kamera, mikrofon, konum: hicbiri kullanilmiyor, kapat.
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        return $response;
    }
}
