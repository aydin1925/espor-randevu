<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Canliya cikis oncesi elle deneme hesabi.
 *
 * DatabaseSeeder'a BILEREK baglanmadi: canlida "php artisan db:seed"
 * calistirildiginda deneme hesabi olusmasin. Elle cagrilir:
 *
 *     php artisan db:seed --class=TestStudentSeeder
 *
 * Profil alanlari (ogrenci numarasi, fakulte, bolum, telefon) BOS
 * birakildi. Boylece hesapla girildiginde /profil-tamamla ekrani
 * devreye giriyor ve ogrencinin gercek yolu bastan yuruyuyor.
 * E-posta dogrulanmis isaretli, cunku MAIL_MAILER=log oldugu surece
 * dogrulama linki yalnizca log dosyasina yaziliyor.
 *
 * Canliya almadan once bu dosya silinebilir.
 */
class TestStudentSeeder extends Seeder
{
    public const EMAIL = 'testogrenci@harran.edu.tr';

    public const PASSWORD = 'Deneme1234!';

    public function run(): void
    {
        $user = User::withTrashed()->updateOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => 'Deneme Öğrenci',
                'password' => Hash::make(self::PASSWORD),
                'role' => UserRole::Student,
                'is_active' => true,
                'student_no' => null,
                'faculty' => null,
                'department' => null,
                'phone' => null,
            ],
        );

        // deleted_at ve email_verified_at fillable DEGIL, toplu atamayla
        // gecmiyorlar: ikisi de ayrica ele aliniyor.
        if ($user->trashed()) {
            $user->restore();
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $this->command->info('Deneme ogrencisi hazir: '.self::EMAIL);
    }
}
