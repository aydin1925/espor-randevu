<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\KvkkConsent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        /*
         * Ogrenci numarasi, fakulte, bolum ve telefon burada SORULMAZ.
         * Onlar /profil-tamamla ekraninda toplaniyor, cunku Google ile
         * giren kullanici bu formdan hic gecmiyor. Tek kapi olmasi icin
         * ikisi de ayni yere yonlendiriliyor.
         */
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'kvkk' => ['accepted'],
        ], [
            'kvkk.accepted' => 'Devam edebilmek için aydınlatma metnini onaylaman gerekiyor.',
        ])->validate();

        // Kullanici ve riza kaydi birlikte olusur: biri yazilip digeri
        // yazilamazsa ortada onaysiz bir hesap kalmamali.
        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => Str::lower(trim($input['email'])),
                'password' => $input['password'],
                'role' => UserRole::Student,
            ]);

            KvkkConsent::create([
                'user_id' => $user->id,
                'version' => (string) config('espor.kvkk_version'),
                'consented_at' => now(),
                'ip' => Request::ip(),
                'user_agent' => Str::limit(Request::userAgent() ?? '', 250, ''),
            ]);

            return $user;
        });
    }
}
