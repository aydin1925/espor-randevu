<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kapanis kaydi: tatil, sinav haftasi, turnuva veya tek cihazin bakimi.
 * device_id bossa tum merkez, doluysa sadece o cihaz kapalidir.
 */
class CalendarBlock extends Model
{
    protected $fillable = [
        'device_id', 'starts_on', 'ends_on', 'starts_hour', 'ends_hour', 'reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'starts_hour' => 'integer',
            'ends_hour' => 'integer',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCenterWide(): bool
    {
        return $this->device_id === null;
    }

    public function isWholeDay(): bool
    {
        return $this->starts_hour === null || $this->ends_hour === null;
    }

    public function coversHour(int $hour): bool
    {
        if ($this->isWholeDay()) {
            return true;
        }

        return $hour >= $this->starts_hour && $hour < $this->ends_hour;
    }

    public function scopeCoveringDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date);
    }

    /**
     * Bir tarih araligina degen tum kapanislar.
     *
     * Gun seridi 7 gunun doluluğunu birden soruyor. Her gun icin ayri
     * sorgu atmak yerine araligi tek sorguda cekip bellekte gunlere
     * dagitiyoruz.
     */
    public function scopeCoveringRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereDate('starts_on', '<=', $to)
            ->whereDate('ends_on', '>=', $from);
    }
}
