<?php

use App\Services\AvailabilityWindow;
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

/*
 * Kuyruk islerini bosaltir.
 *
 * Butun bildirimler ShouldQueue: randevu onayi/reddi maili, Telegram
 * mesaji, musaitlik hatirlatmasi, nobet takasi. Yani istek sirasinda
 * yalnizca jobs tablosuna bir satir yaziliyor; isi yapan ayri bir surec.
 *
 * Paylasimli sunucuda surekli calisan bir isci (queue:work daemon)
 * baslatilamaz, bu yuzden isci dakikada bir baslayip kuyruk bosalinca
 * kendiliginden cikiyor. Zamanlayiciya konmasinin sebebi: cron zaten
 * zorunlu, withoutOverlapping() iki iscinin cakismasini engelliyor ve
 * butun zamanlama tek dosyada kaliyor.
 *
 * BU SATIR OLMAZSA hicbir bildirim gitmez ve hata da gorunmez: isler
 * jobs tablosunda birikir, panelde her sey normal gozukur. Sistemin en
 * sessiz kirilma noktasi burasi.
 *
 * --stop-when-empty : kuyruk bosalinca cik, bir dakika bosa bekleme
 * --max-time=55     : ne olursa olsun 55 saniyede cik, sonraki cron
 *                     tetiklemesine yer birak
 */
Schedule::command('queue:work --stop-when-empty --max-time=55')
    ->everyMinute()
    ->withoutOverlapping();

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

/*
 * Nobet cizelgesi.
 *
 * Sira onemli: hatirlatma CUMA aksami gidiyor, taslak PAZAR aksami
 * uretiliyor. Arada iki gun var ki hatirlatmayi alan kisi bos
 * saatlerini girecek zamani bulsun; taslak once uretilse hatirlatma
 * bir ise yaramazdi.
 *
 * Taslak yayinlanmiyor: yayinlamak randevu saatlerini daralttigi icin
 * karar insanda kaliyor. Yonetici pazartesi sabahina kadar bakip
 * Cizelge ekranindan yayinliyor.
 */
// Saat AvailabilityWindow'dan geliyor: hatirlatma maili ile panel
// kilidi ayni anda baslamali. Iki yere elle yazilsaydi biri
// degistiginde mail cuma 19:00'da gidip kilit baska bir saatte
// baslardi - kullanici once engeli gorur, sebebini sonra ogrenirdi.
Schedule::command('shifts:remind')
    ->fridays()
    ->at(AvailabilityWindow::OPENS_AT)
    ->withoutOverlapping();

Schedule::command('shifts:draft')
    ->sundays()
    ->at('18:00')
    ->withoutOverlapping();
