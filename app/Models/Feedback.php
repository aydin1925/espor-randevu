<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ogrenci geri bildirimi.
 *
 * Anonim gonderildiyse user_id ve reservation_id BOS birakilir. Bu bir
 * eksiklik degil, tasarimin kendisi: ikisinden biri saklansa yonetici
 * yazani bulabilirdi ve "anonim" sozu yalan olurdu.
 */
class Feedback extends Model
{
    protected $table = 'feedbacks';

    protected $fillable = [
        'reservation_id', 'user_id', 'rating', 'comment',
        'is_anonymous', 'status', 'moderated_by', 'moderated_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_anonymous' => 'boolean',
            'moderated_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function moderatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    /** Ekranda gosterilecek yazar adi. */
    public function authorName(): string
    {
        if ($this->is_anonymous) {
            return 'Anonim';
        }

        return $this->user?->name ?? 'Silinmiş hesap';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Onaylandı',
            'hidden' => 'Gizlendi',
            default => 'Bekliyor',
        };
    }
}
