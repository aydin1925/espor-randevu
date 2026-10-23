<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * E-postanin universiteye ait olmasini zorunlu kilar.
 *
 * Tek istisna: .env'de tanimli superadmin hesabi. Sistemi kuran kisinin
 * kurumsal adresi olmayabilir ve o hesabin kendini kilitlemesi anlamsiz
 * olurdu.
 */
class UniversityEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! str_contains($value, '@')) {
            return; // 'email' kurali zaten bunu yakalar
        }

        $email = Str::lower(trim($value));

        if ($email === Str::lower((string) config('app.superadmin_email'))) {
            return;
        }

        $domain = Str::after($email, '@');

        /** @var array<int, string> $allowed */
        $allowed = config('espor.allowed_email_domains', []);

        if ($allowed === []) {
            return;
        }

        foreach ($allowed as $allowedDomain) {
            if ($domain === Str::lower($allowedDomain)) {
                return;
            }
        }

        $fail(sprintf(
            'Yalnızca üniversite e-posta adresiyle kayıt olunabilir (%s).',
            implode(', ', array_map(fn (string $d): string => '@'.$d, $allowed)),
        ));
    }
}
