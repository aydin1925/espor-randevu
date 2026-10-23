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

    /**
     * Karara baglanmadan suresi doldu.
     *
     * Iptalden ayri tutuluyor: iptali BIRI yapar, sure dolmasi kimsenin
     * karari degildir. Ayrica raporda "kac talep karara baglanmadan dustu"
     * sayisi, yoneticilerin panele ne siklikta baktigini gosterir.
     */
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Onay bekliyor',
            self::Approved => 'Onaylandı',
            self::Rejected => 'Reddedildi',
            self::Cancelled => 'İptal edildi',
            self::Completed => 'Tamamlandı',
            self::NoShow => 'Gelinmedi',
            self::Expired => 'Süresi doldu',
        };
    }

    /**
     * Bu durumdaki bir randevu doluluk defterinde yer tutar mi?
     * Ret, iptal ve sure dolmasinda slot satirlari silindigi icin
     * onlar yer tutmaz.
     */
    public function holdsSlots(): bool
    {
        return in_array($this, [self::Pending, self::Approved, self::Completed, self::NoShow], true);
    }

    /** Ogrencinin artik degistiremeyecegi durumlar. */
    public function isFinal(): bool
    {
        return in_array(
            $this,
            [self::Rejected, self::Cancelled, self::Completed, self::NoShow, self::Expired],
            true,
        );
    }
}
