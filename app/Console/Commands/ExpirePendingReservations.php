<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpirePendingReservations extends Command
{
    protected $signature = 'reservations:expire-pending';

    protected $description = 'Suresi dolan bekleyen randevu taleplerini dusurur ve saatleri serbest birakir';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expirePending();

        $this->info($count > 0
            ? "{$count} talep dusuruldu."
            : 'Suresi dolan talep yok.');

        return self::SUCCESS;
    }
}
