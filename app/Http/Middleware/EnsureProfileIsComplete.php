<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Profili eksik olan ogrenciyi randevu sayfalarindan uzak tutar.
 *
 * Kimlik kapisi girise degil, KAYNAGA konuldu: giris olmak zararsiz bir
 * eylem, korunmasi gereken sey randevu. Boylece kullanici giris aninda
 * yorulmuyor, ama randevu almadan once kim oldugunu soyluyor.
 */
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasCompleteProfile()) {
            return redirect()
                ->route('profile.complete')
                ->with('status', 'Randevu alabilmek için önce profilini tamamlaman gerekiyor.');
        }

        return $next($request);
    }
}
