<?php

namespace App\Exceptions;

use RuntimeException;

/** Takas kurallarini kullaniciya gosterilebilir mesaja cevirir. */
class ShiftSwapException extends RuntimeException
{
    public static function notYourShift(): self
    {
        return new self('Yalnızca kendi nöbetini teklif edebilirsin.');
    }

    public static function weekNotPublished(): self
    {
        return new self('Çizelge henüz yayınlanmadı, takas edilecek bir nöbet yok.');
    }

    public static function inThePast(): self
    {
        return new self('Geçmiş bir saat takas edilemez.');
    }

    public static function invalidTarget(): self
    {
        return new self('Nöbeti yalnızca aktif bir ekip üyesine devredebilirsin.');
    }

    public static function targetShiftMismatch(): self
    {
        return new self('Karşılığında seçtiğin saat o kişiye ait değil.');
    }

    public static function alreadyPending(): self
    {
        return new self('Bu nöbet için zaten cevap bekleyen bir teklifin var.');
    }

    public static function notPending(): self
    {
        return new self('Bu teklif zaten sonuçlanmış.');
    }

    public static function collision(string $label): self
    {
        return new self("Karşı tarafın {$label} saatinde zaten nöbeti var.");
    }
}
