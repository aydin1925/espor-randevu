<?php

namespace App\Models;

use App\Enums\SwapStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Takas veya devir teklifi.
 *
 * target_assignment_id dolu ise takas, bos ise devir. Ikisi ayni durum
 * makinesini paylasiyor, fark tek kolonda.
 */
class ShiftSwapRequest extends Model
{
    protected $fillable = [
        'work_week_id', 'assignment_id', 'requested_by',
        'target_user_id', 'target_assignment_id', 'status', 'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SwapStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    public function isSwap(): bool
    {
        return $this->target_assignment_id !== null;
    }

    /** @return BelongsTo<ShiftAssignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'assignment_id');
    }

    /** @return BelongsTo<ShiftAssignment, $this> */
    public function targetAssignment(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'target_assignment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    /** @return BelongsTo<WorkWeek, $this> */
    public function workWeek(): BelongsTo
    {
        return $this->belongsTo(WorkWeek::class);
    }
}
