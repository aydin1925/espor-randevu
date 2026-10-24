<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Yonetim panelinde bosta kalma zaman asimi.
 *
 * Neden ayri bir sure: oturum omru (SESSION_LIFETIME) herkes icin ayni
 * ve uzun. Ogrenci icin bu sorun degil - en fazla kendi randevusunu
 * gorur. Ama panelde butun ogrencilerin kisisel verileri var; acik
 * birakilmis bir yonetici ekrani, ortak kullanilan bir bilgisayarda
 * ciddi bir risk.
 *
 * Oturum omrunun kendisini kisaltmak ogrenciyi de surekli disari atardi,
 * o yuzden kisitlama yalnizca panele uygulaniyor.
 */
class EnsureSessionIsNotIdle
{
    private const KEY = 'panel_last_activity_at';

    public function handle(Request $request, Closure $next): Response
    {
        $timeout = (int) config('espor.admin_idle_timeout_minutes', 30);

        if ($timeout < 1 || ! Auth::check()) {
            return $next($request);
        }

        $lastActivity = $request->session()->get(self::KEY);

        if ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) > $timeout * 60) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => "Güvenlik için {$timeout} dakika işlem yapılmadığından oturumun kapatıldı.",
            ]);
        }

        $request->session()->put(self::KEY, now()->timestamp);

        return $next($request);
    }
}
