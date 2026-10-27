<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Zamanlanmis gorevler
|--------------------------------------------------------------------------
|
| Bu tanimlar tek basina bir sey yapmaz. Sunucuda dakikada bir calisan
| TEK bir cron satiri gerekir; hangi gorevin sirasi geldigine Laravel
| kendi karar verir:
|
|   * * * * * cd /proje/yolu && php artisan schedule:run >> /dev/null 2>&1
|
| Cron kurulmazsa sistem hata vermez - bu isler yalnizca hic calismaz.
| Sessiz basarisizlik oldugu icin dagitim kontrol listesine yazilmali.
|
| withoutOverlapping(): bir calistirma uzun surerse ikincisi baslamaz,
| boylece ayni talebi iki surec birden dusurmeye calismaz.
|
*/

Schedule::command('reservations:expire-pending')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('reservations:complete-finished')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Gece yedegi. Saat 03:00 secildi: merkez 24 saat acik olsa da o saatte
// trafik en dusuk, yedek alma sirasindaki yavaslama kimseyi etkilemez.
Schedule::command('backup:database')
    ->dailyAt('03:00')
    ->withoutOverlapping();
