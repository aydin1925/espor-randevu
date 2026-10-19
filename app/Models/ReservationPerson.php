<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationPerson extends Model
{
    protected $fillable = [
        'reservation_id', 'first_name', 'last_name',
        'department', 'student_no', 'phone', 'is_external',
    ];

    protected function casts(): array
    {
        return ['is_external' => 'boolean'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }
}
