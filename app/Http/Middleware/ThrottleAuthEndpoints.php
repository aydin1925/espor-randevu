<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kayit ve sifre sifirlama uclarina hiz siniri.
 *
 * Giris ucunun siniri Fortify'da zaten tanimli (dakikada 5). Burada
 * eksik kalan ikisi kapatiliyor:
 *
 *   - Kayit: alan adi kisiti kalktigi icin herkes hesap acabiliyor.
 *     Sinir olmazsa otomatik bir betik dakikada yuzlerce hesap acar,
 *     kullanici tablosu ve mail kuyrugu sisir.
 *   - Sifre sifirlama: sinirsizken birine dakikada yuzlerce mail
 *     gonderilebilir (mail bombasi) ve SMTP kotamiz tukenir.
 *
 * Fortify kendi rotalarini kendi tanimladigi icin middleware'i rota
 * bazinda ekleyemiyoruz; bu yuzden tek bir middleware butun Fortify
 * rotalarina takiliyor ve hangisine ne uygulanacagina kendisi karar
 * veriyor. Cikis gibi zararsiz uclar sinirsiz kaliyor.
 */
class ThrottleAuthEndpoints
{
    /**
     * Anahtarin neye gore uretilecegi tehdide gore degisir:
     *
     *   kayit           -> IP. Tehdit toplu hesap acmak. Saldirgan her
     *                      denemede farkli e-posta kullanir; e-postayi
     *                      anahtara katmak siniri tamamen etkisiz kilar.
     *   sifre sifirlama -> e-posta + IP. Tehdit belirli bir kisiye mail
     *                      bombardimani. Ayni IP'den farkli adreslere
     *                      bakmak mesru olabilir.
     *
     * @var array<string, array{limit: int, decay: int, by: string}>
     */
    private const RULES = [
        'register.store' => ['limit' => 5, 'decay' => 60, 'by' => 'ip'],
        'password.email' => ['limit' => 5, 'decay' => 60, 'by' => 'email_ip'],
        'password.update' => ['limit' => 5, 'decay' => 60, 'by' => 'email_ip'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        foreach (self::RULES as $routeName => $rule) {
            if (! $request->routeIs($routeName)) {
                continue;
            }

            $key = $this->key($routeName, $rule['by'], $request);

            if (RateLimiter::tooManyAttempts($key, $rule['limit'])) {
                $seconds = RateLimiter::availableIn($key);

                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors([
                        'email' => "Çok fazla deneme yaptın. {$seconds} saniye sonra tekrar dene.",
                    ]);
            }

            RateLimiter::hit($key, $rule['decay']);

            break;
        }

        return $next($request);
    }

    private function key(string $routeName, string $by, Request $request): string
    {
        $ip = (string) $request->ip();

        if ($by === 'ip') {
            return 'auth:'.$routeName.'|'.$ip;
        }

        return 'auth:'.$routeName.'|'.Str::lower((string) $request->input('email')).'|'.$ip;
    }
}
