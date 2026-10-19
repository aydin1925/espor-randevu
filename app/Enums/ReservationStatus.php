<?php

namespace App\Enums;

enum ReservationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Onay bekliyor',
            self::Approved => 'Onaylandı',
            self::Rejected => 'Reddedildi',
            self::Cancelled => 'İptal edildi',
            self::Completed => 'Tamamlandı',
            self::NoShow => 'Gelinmedi',
        };
    }

    /**
     * Bu durumdaki bir randevu doluluk defterinde yer tutar mi?
     * Ret ve iptalde slot satirlari silindigi icin onlar yer tutmaz.
     */
    public function holdsSlots(): bool
    {
        return in_array($this, [self::Pending, self::Approved, self::Completed, self::NoShow], true);
    }

    /** Ogrencinin artik degistiremeyecegi durumlar. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Rejected, self::Cancelled, self::Completed, self::NoShow], true);
    }
}
