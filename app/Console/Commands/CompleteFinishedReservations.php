<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class CompleteFinishedReservations extends Command
{
    protected $signature = 'reservations:complete-finished';

    protected $description = 'Saati gecmis onayli randevulari tamamlandi olarak isaretler';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->completeFinished();

        $this->info($count > 0
            ? "{$count} randevu tamamlandi olarak isaretlendi."
            : 'Tamamlanacak randevu yok.');

        return self::SUCCESS;
    }
}
