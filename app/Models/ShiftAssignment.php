<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cizelge satiri: su gun su saatte merkezden sorumlu kisi. */
class ShiftAssignment extends Model
{
    protected $fillable = ['work_week_id', 'user_id', 'date', 'hour'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hour' => 'integer',
        ];
    }

    public function label(): string
    {
        return $this->date->translatedFormat('d F, l').' '.sprintf('%02d:00', $this->hour);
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
