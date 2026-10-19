<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Maintenance => 'Bakımda',
            self::Inactive => 'Pasif',
        };
    }

    /** Sadece aktif cihazlara randevu alinabilir. */
    public function isBookable(): bool
    {
        return $this === self::Active;
    }
}
