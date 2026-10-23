<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Ilk superadmin hesabi. Kullanici adi ve sifre .env dosyasindaki
     * SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD satirlarindan okunur.
     */
    public function run(): void
    {
        $email = config('app.superadmin_email');
        $password = config('app.superadmin_password');

        if (! $email || ! $password) {
            $this->command->warn('SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD .env dosyasinda tanimli degil, superadmin olusturulmadi.');

            return;
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Süper Yönetici',
                'password' => Hash::make($password),
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ],
        );

        // email_verified_at bilerek fillable DEGIL: toplu atamayla
        // doldurulabilmesi bir guvenlik acigi olurdu. Bu yuzden ayrica
        // isaretleniyor. Bu satir olmadan temiz kurulumda superadmin
        // panele giremez, dogrulama linki de log dosyasinda kalir.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
    }
}
