<?php

namespace App\Enums;

/** Takas/devir teklifinin durumu. */
enum SwapStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Cevap bekliyor',
            self::Accepted => 'Kabul edildi',
            self::Declined => 'Reddedildi',
            self::Cancelled => 'Geri çekildi',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
