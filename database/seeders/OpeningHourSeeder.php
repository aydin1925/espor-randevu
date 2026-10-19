<?php

namespace Database\Seeders;

use App\Models\OpeningHour;
use Illuminate\Database\Seeder;

class OpeningHourSeeder extends Seeder
{
    public function run(): void
    {
        // Merkez 24 saat acik: her gun 00:00 - 24:00.
        // Ileride gece saatleri kapatilmak istenirse bu satirlar
        // admin panelinden degistirilir, kod degismez.
        for ($weekday = 0; $weekday <= 6; $weekday++) {
            OpeningHour::updateOrCreate(
                ['weekday' => $weekday],
                [
                    'opens_hour' => 0,
                    'closes_hour' => 24,
                    'is_closed' => false,
                ],
            );
        }
    }
}
