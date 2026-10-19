<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'daily_quota_hours',
                'value' => '24',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'Öğrenci başına günlük en fazla saat',
            ],
            [
                'key' => 'min_reservation_hours',
                'value' => '1',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'En kısa randevu süresi (saat)',
            ],
            [
                'key' => 'max_reservation_hours',
                'value' => '6',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'En uzun randevu süresi (saat)',
            ],
            [
                'key' => 'cancellation_deadline_hours',
                'value' => '2',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'Randevudan kaç saat öncesine kadar iptal edilebilir',
            ],
            [
                'key' => 'pending_expire_hours',
                'value' => '12',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'Karara bağlanmayan talep kaç saat sonra düşer',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
