<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\SocialLoginException;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Google'dan donen kimligi sistemdeki bir kullaniciyla eslestirir.
 *
 * Eslestirme sirasi onemli:
 *   1. google_id  - bu Google hesabi daha once baglanmis mi
 *   2. e-posta    - ayni kisi sifreyle kayit olmus olabilir, hesabi BAGLA
 *   3. yoksa yeni hesap
 *
 * Ikinci adim atlanirsa ayni kisi iki hesaba sahip olur ve gunluk kotayi
 * iki kez kullanir.
 */
class GoogleLoginService
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    /**
     * @throws SocialLoginException
     */
    public function resolve(SocialiteUser $googleUser): User
    {
        $email = Str::lower(trim((string) $googleUser->getEmail()));

        if ($email === '') {
            throw SocialLoginException::missingEmail();
        }

        $googleId = (string) $googleUser->getId();

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if ($user) {
            // Askiya alinmis hesap Google'dan da giremez. Bu kontrol olmazsa
            // sifre girisi kapatilan biri Google kapisindan dolanirdi.
            if (! $user->is_active) {
                throw SocialLoginException::accountDisabled();
            }

            return $this->linkExisting($user, $googleId, $googleUser);
        }

        return $this->createNew($email, $googleId, $googleUser);
    }

    private function linkExisting(User $user, string $googleId, SocialiteUser $googleUser): User
    {
        $wasLinked = filled($user->google_id);

        $user->forceFill([
            'google_id' => $googleId,
            'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
        ]);

        // Google adresi dogrulanmis kabul edilir: Google zaten dogrulamadan
        // hesabi kullandirmiyor. Ayrica dogrulama maili gondermek, mail
        // teslimi en kirilgan parcamizken gereksiz bir risk olurdu.
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()]);
        }

        $user->save();

        if (! $wasLinked) {
            $this->logger->log(
                action: 'auth.google_linked',
                subject: $user,
                description: 'Mevcut hesaba Google girisi baglandi.',
                actor: $user,
            );
        }

        return $user;
    }

    private function createNew(string $email, string $googleId, SocialiteUser $googleUser): User
    {
        return DB::transaction(function () use ($email, $googleId, $googleUser): User {
            $user = User::create([
                'name' => $googleUser->getName() ?: Str::before($email, '@'),
                'email' => $email,
                'role' => UserRole::Student,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
            ]);

            // email_verified_at bilerek fillable degil, ayrica isaretleniyor
            $user->markEmailAsVerified();

            $this->logger->log(
                action: 'auth.google_registered',
                subject: $user,
                description: 'Google ile yeni hesap olusturuldu.',
                actor: $user,
            );

            return $user;
        });
    }
}
