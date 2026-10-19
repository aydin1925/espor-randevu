<?php

namespace Database\Seeders;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use App\Models\Device;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        // 10 bilgisayar: her birinde tek kisi oynar
        for ($i = 1; $i <= 10; $i++) {
            $code = sprintf('PC-%02d', $i);

            Device::updateOrCreate(
                ['code' => $code],
                [
                    'name' => null,
                    'type' => DeviceType::Pc,
                    'capacity' => 1,
                    'status' => DeviceStatus::Active,
                    'sort_order' => $i,
                ],
            );
        }

        // 1 PlayStation: tek cihazda birden fazla kisi oynayabilir
        Device::updateOrCreate(
            ['code' => 'PS-01'],
            [
                'name' => null,
                'type' => DeviceType::Console,
                'capacity' => 4,
                'status' => DeviceStatus::Active,
                'sort_order' => 100,
            ],
        );
    }
}
