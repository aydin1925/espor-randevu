<?php

namespace App\Console\Commands;

use App\Models\WorkWeek;
use App\Services\ShiftPlanner;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Gelecek haftanin cizelge TASLAGINI hazirlar.
 *
 * Yayinlamaz. Sebep: cizelge yayinlandigi anda randevu saatlerini
 * daraltiyor. Kimsenin bakmadigi bir uretim, bildirimini unutan iki
 * kisi yuzunden merkezi yarim gun kapatabilirdi. Taslagi makine
 * hazirliyor, sorumlulugu insan ustune aliyor.
 *
 * Pazar aksami calisiyor: hafta sonu bildirimler tamamlanmis oluyor,
 * yonetici pazartesi sabahina kadar bakip yayinlayabiliyor.
 */
class DraftShiftSchedule extends Command
{
    protected $signature = 'shifts:draft {--week= : Hangi haftanin taslagi (Y-m-d, o gunun haftasi). Varsayilan: gelecek hafta}';

    protected $description = 'Gelecek haftanin nobet cizelgesi taslagini uretir (yayinlamaz)';

    public function handle(ShiftPlanner $planner): int
    {
        $date = $this->option('week')
            ? CarbonImmutable::parse($this->option('week'))
            : CarbonImmutable::now()->addWeek();

        $week = WorkWeek::forWeekOf($date);

        if ($week->isPublished()) {
            $this->warn($week->label().' zaten yayinlanmis, taslak uretilmedi.');

            return self::SUCCESS;
        }

        $result = $planner->generate($week);

        $this->info(sprintf(
            '%s: %d saate nobetci yazildi, %d saat bos kaldi.',
            $week->label(),
            $result['assigned'],
            count($result['uncovered']),
        ));

        if ($result['uncovered'] !== []) {
            $this->line('Bos kalan saatler randevuya kapali gorunur; yayinlamadan once bakilmali.');
        }

        return self::SUCCESS;
    }
}
