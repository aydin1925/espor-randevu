<?php

namespace App\Enums;

enum DeviceType: string
{
    case Pc = 'pc';
    case Console = 'console';

    public function label(): string
    {
        return match ($this) {
            self::Pc => 'Bilgisayar',
            self::Console => 'PlayStation',
        };
    }
}
