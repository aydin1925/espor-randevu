<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [

            // ---- merkezin ana salteri ----

            [
                'key' => 'reservations_open',
                'value' => '1',
                'type' => 'bool',
                'group' => 'reservation',
                'label' => 'Merkez randevuya açık',
            ],

            // ---- randevu kurallari ----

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
            [
                'key' => 'min_staff_per_hour',
                'value' => '1',
                'type' => 'int',
                'group' => 'reservation',
                'label' => 'Bir saatte en az kaç kişi nöbetçi olsun',
            ],

            // ---- iletisim bilgileri ----
            //
            // Koda gomulu degil, cunku degisince kod degismemeli: merkezin
            // telefonu degistiginde birinin bilgisayarindan deploy almak
            // gerekmez. Bos birakilani footer hic yazmaz.

            [
                'key' => 'contact_email',
                'value' => '',
                'type' => 'string',
                'group' => 'contact',
                'label' => 'İletişim e-postası',
            ],
            [
                'key' => 'contact_phone',
                'value' => '',
                'type' => 'string',
                'group' => 'contact',
                'label' => 'Telefon',
            ],
            [
                'key' => 'contact_instagram',
                'value' => '',
                'type' => 'string',
                'group' => 'contact',
                'label' => 'Instagram kullanıcı adı',
            ],
            [
                'key' => 'contact_address',
                'value' => '',
                'type' => 'string',
                'group' => 'contact',
                'label' => 'Adres',
            ],
            [
                'key' => 'footer_note',
                'value' => '',
                'type' => 'string',
                'group' => 'contact',
                'label' => 'Footer notu',
            ],
        ];

        foreach ($settings as $setting) {
            $existing = Setting::where('key', $setting['key'])->first();

            /*
             * Var olan bir ayarin DEGERI ezilmez.
             *
             * Eskiden updateOrCreate kullaniliyordu ve her seed calismasi
             * butun degerleri varsayilana donduruyordu. Deploy sirasinda
             * db:seed calistirmak, yoneticinin panelden kapattigi merkezi
             * sessizce geri acardi. Burada yalnizca tanim bilgileri
             * (etiket, grup, tip) guncellenir; deger yoneticiye aittir.
             */
            if ($existing) {
                $existing->update(Arr::except($setting, ['key', 'value']));

                continue;
            }

            Setting::create($setting);
        }
    }
}
