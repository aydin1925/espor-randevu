<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Is kurali ihlallerini kullaniciya gosterilebilir mesaja cevirir.
 * Teknik hatalar (veritabani, ag) bu sinifa girmez.
 */
class ReservationException extends RuntimeException
{
    public static function notWholeHours(): self
    {
        return new self('Randevu tam saatle başlayıp tam saatte bitmelidir.');
    }

    public static function endBeforeStart(): self
    {
        return new self('Bitiş saati başlangıçtan sonra olmalıdır.');
    }

    public static function inThePast(): self
    {
        return new self('Geçmiş bir saat için randevu alınamaz.');
    }

    public static function tooShort(int $minHours): self
    {
        return new self("Randevu en az {$minHours} saat olmalıdır.");
    }

    public static function tooLong(int $maxHours): self
    {
        return new self("Randevu en fazla {$maxHours} saat olabilir.");
    }

    public static function centerClosed(string $date, int $hour): self
    {
        return new self(sprintf('%s günü saat %02d:00 için merkez kapalı.', $date, $hour));
    }

    /**
     * Ana salter kapali.
     *
     * centerClosed'dan ayri bir mesaj: "su gun su saat kapali" demek,
     * baska bir saat denemeye davet eder. Burada denenecek bir saat yok.
     */
    public static function centerNotAcceptingRequests(): self
    {
        return new self('Merkez şu anda randevuya kapalı.');
    }

    public static function quotaExceeded(int $quotaHours): self
    {
        return new self("Günlük {$quotaHours} saatlik randevu hakkını aşıyorsun.");
    }

    public static function notEnoughDevices(int $requested, int $available): self
    {
        return new self("Seçtiğin saatlerde {$requested} cihaz boş değil (boş cihaz: {$available}).");
    }

    public static function capacityExceeded(int $capacity, int $personCount): self
    {
        return new self("Seçilen cihazlar en fazla {$capacity} kişiliktir, {$personCount} kişi için yetmiyor.");
    }

    public static function peopleCountMismatch(int $expected): self
    {
        return new self("Kendin dışında {$expected} kişinin bilgisini girmelisin.");
    }

    /** Eszamanli talepte veritabani kisiti devreye girdiginde. */
    public static function slotJustTaken(): self
    {
        return new self('Bu saat az önce doldu. Lütfen başka bir saat seç.');
    }

    public static function notPending(): self
    {
        return new self('Bu talep zaten karara bağlanmış.');
    }

    public static function rejectReasonRequired(): self
    {
        return new self('Ret gerekçesi yazmalısın.');
    }

    public static function cannotCancel(): self
    {
        return new self('Bu randevu artık iptal edilemez.');
    }

    public static function notAllowed(): self
    {
        return new self('Bu işlem için yetkin yok.');
    }

    public static function cancellationDeadlinePassed(int $hours): self
    {
        return new self("Randevuya {$hours} saatten az kaldığı için iptal edilemez.");
    }
}
