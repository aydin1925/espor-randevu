<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Süper Yönetici',
            self::Admin => 'Yönetici',
            self::Student => 'Öğrenci',
        };
    }

    /** Panele girebilen roller. */
    public function isStaff(): bool
    {
        return $this !== self::Student;
    }
}
