<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Append-only hareket kaydi.
 * Yazildiktan sonra ne guncellenebilir ne silinebilir; boylece log,
 * gerektiginde ilgili birime gosterilebilecek bir kanit olur.
 */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'actor_role', 'action', 'subject_type', 'subject_id',
        'description', 'meta', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new RuntimeException('Hareket kayitlari degistirilemez.');
        });

        static::deleting(function (): never {
            throw new RuntimeException('Hareket kayitlari silinemez.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
