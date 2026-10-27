<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupDatabase extends Command
{
    protected $signature = 'backup:database';

    protected $description = 'Veritabaninin sikistirilmis yedegini alir ve eski yedekleri temizler';

    public function handle(DatabaseBackup $backup): int
    {
        $dosya = $backup->run();
        $boyut = Storage::disk($backup->disk())->size($dosya);

        $this->info(sprintf(
            'Yedek alindi: %s (%s KB, disk: %s)',
            $dosya,
            number_format($boyut / 1024, 1),
            $backup->disk(),
        ));

        $this->line('Saklanan yedek sayisi: '.count($backup->listBackups()));

        return self::SUCCESS;
    }
}
