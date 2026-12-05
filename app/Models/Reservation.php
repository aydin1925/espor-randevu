<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    protected $fillable = [
        'user_id', 'starts_at', 'ends_at', 'device_type', 'device_count', 'person_count',
        'status', 'student_note', 'rules_version', 'reject_reason', 'cancel_reason', 'feedback_given_at',
        'decided_by', 'decided_at', 'cancelled_by', 'cancelled_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'feedback_given_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => ReservationStatus::class,
            'device_type' => DeviceType::class,
            'device_count' => 'integer',
            'person_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** Doluluk defterindeki satirlar: cihaz x saat. */
    public function slots(): HasMany
    {
        return $this->hasMany(ReservationSlot::class);
    }

    /** Grup randevusundaki diger kisiler. */
    public function people(): HasMany
    {
        return $this->hasMany(ReservationPerson::class);
    }

    /** Randevunun kac saat surdugu (bitis dislayici oldugu icin fark dogrudan saat sayisi). */
    public function hourCount(): int
    {
        return (int) $this->starts_at->diffInHours($this->ends_at);
    }

    /** Bu randevunun toplam kapladigi cihaz-saat (kota hesabinda kullanilir). */
    public function deviceHourCount(): int
    {
        return $this->hourCount() * $this->device_count;
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ReservationStatus::Pending);
    }

    public function scopeStatus(Builder $query, ReservationStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Geri bildirim yazilabilir mi?
     *
     * Yalnizca TAMAMLANMIS randevular degerlendirilebilir - merkezi
     * gercekten kullanmis biri yazsin diye. Ve her randevu icin bir kez.
     */
    public function canBeRated(): bool
    {
        return $this->status === ReservationStatus::Completed
            && $this->feedback_given_at === null;
    }
}
