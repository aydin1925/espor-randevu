<?php

namespace App\Http\Middleware;

use App\Services\AvailabilityWindow;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bos saatini bildirmeyen personeli paneldeki her isten uzak tutar.
 *
 * EnsureProfileIsComplete kapiyi kaynagin onune koyuyordu: profil
 * yalnizca randevu almak icin gerekli, o yuzden yalnizca randevu
 * ekranlarini kapatiyor. Burada ayni mantik gecerli degil - cizelge
 * bir kisinin degil EKIBIN isi ve cevap vermeyen kisi herkesin
 * haftasini bekletiyor. Bu yuzden kapi panelin tamaminda.
 *
 * Kapi bilerek DAR bir zaman araliginda aciliyor (cuma aksami ->
 * taslak uretimi). Surekli acik olsaydi insanlar on gun sonrasinin
 * ders programini bilmedikleri icin rastgele isaretler, cizelge de
 * yanlis veriyle kurulurdu.
 *
 * Cikis yolu her zaman var: "bu hafta hic musait degilim" de bir
 * cevap. Olmasaydi sinav haftasindaki kisi panele bir daha hic
 * giremezdi.
 */
class EnsureAvailabilityIsDeclared
{
    public function __construct(private readonly AvailabilityWindow $window) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->window->blocks($request->user())) {
            return $next($request);
        }

        /*
         * Formun kendisi disarida kalmali, yoksa kullanici
         * cevaplayacagi sayfaya da giremez ve sonsuz donguye girer.
         * Ayni emniyet profil ekraninda da var.
         */
        if ($request->routeIs('panel.availability.*')) {
            return $next($request);
        }

        return redirect()
            ->route('panel.availability.index')
            ->with('status', 'Gelecek haftanın boş saatlerini bildirmeden panelde işlem yapamazsın.');
    }
}
