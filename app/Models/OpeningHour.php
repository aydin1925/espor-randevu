<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Haftalik calisma kurali. Bir KAYIT degil, bir KURAL:
 * "hangi saatler icin randevu alinabilir" sinirini tanimlar.
 */
class OpeningHour extends Model
{
    protected $fillable = ['weekday', 'opens_hour', 'closes_hour', 'is_closed'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'opens_hour' => 'integer',
            'closes_hour' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    /** 0 = Pazar ... 6 = Cumartesi */
    public static function forWeekday(int $weekday): ?self
    {
        return static::where('weekday', $weekday)->first();
    }

    /** Verilen tam saat bu gunun acilis araligina giriyor mu? */
    public function coversHour(int $hour): bool
    {
        if ($this->is_closed || $this->opens_hour === null || $this->closes_hour === null) {
            return false;
        }

        return $hour >= $this->opens_hour && $hour < $this->closes_hour;
    }
}
