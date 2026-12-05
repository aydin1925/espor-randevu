<?php

namespace App\Enums;

/**
 * Bir calisma haftasinin asamasi.
 *
 * Collecting -> Draft -> Published. Geriye donus yok: yayinlanmis bir
 * haftayi yeniden uretmek yerine tek tek duzeltiliyor, cunku yayindan
 * sonra insanlar o cizelgeye gore plan yapmis oluyor.
 */
enum WorkWeekStatus: string
{
    /** Personel bos saatlerini giriyor. */
    case Collecting = 'collecting';

    /** Cizelge uretildi, yoneticinin onayini bekliyor. */
    case Draft = 'draft';

    /** Cizelge yayinda: herkes goruyor, randevu saatlerini daraltiyor. */
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Collecting => 'Boş saatler toplanıyor',
            self::Draft => 'Taslak hazır, onay bekliyor',
            self::Published => 'Yayında',
        };
    }

    /** Musaitlik formu hala degistirilebilir mi? */
    public function acceptsAvailability(): bool
    {
        return $this !== self::Published;
    }
}
