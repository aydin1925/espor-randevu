<?php

namespace App\Exceptions;

use RuntimeException;

class SocialLoginException extends RuntimeException
{
    public static function missingEmail(): self
    {
        return new self('Google hesabından e-posta adresi alınamadı. Lütfen şifreyle giriş yap.');
    }

    public static function accountDisabled(): self
    {
        return new self('Hesabın askıya alınmış. Merkez yönetimiyle iletişime geç.');
    }

    public static function notConfigured(): self
    {
        return new self('Google ile giriş şu anda kullanılamıyor.');
    }

    public static function failed(): self
    {
        return new self('Google ile giriş tamamlanamadı. Lütfen tekrar dene.');
    }
}
