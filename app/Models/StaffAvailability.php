<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Personelin "su gun su saatte bosum" beyani. Saat basina bir satir. */
class StaffAvailability extends Model
{
    protected $fillable = ['work_week_id', 'user_id', 'date', 'hour'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hour' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<WorkWeek, $this> */
    public function workWeek(): BelongsTo
    {
        return $this->belongsTo(WorkWeek::class);
    }
}
