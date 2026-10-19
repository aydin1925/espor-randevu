<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use App\Enums\DeviceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'type', 'capacity', 'status', 'status_note', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'status' => DeviceStatus::class,
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ReservationSlot::class);
    }

    /** Sadece aktif cihazlara randevu alinabilir (bakimda/pasif olanlar disarida kalir). */
    public function scopeBookable(Builder $query): Builder
    {
        return $query->where('status', DeviceStatus::Active);
    }

    public function scopeOfType(Builder $query, DeviceType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function displayName(): string
    {
        return $this->name ? $this->code.' — '.$this->name : $this->code;
    }
}
