<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Doluluk defteri: bir cihazin bir gunun bir saatindeki tek kaydi.
 * UNIQUE(device_id, date, hour) kisiti cift rezervasyonu veritabani
 * seviyesinde engeller; ret/iptalde bu satirlar silinir.
 */
class ReservationSlot extends Model
{
    protected $fillable = ['reservation_id', 'device_id', 'date', 'hour'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hour' => 'integer',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->date)->setTime($this->hour, 0);
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('date', $date);
    }
}
