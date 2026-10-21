<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * Tum hareketler tek noktadan loglanir.
 * Servisler ve Livewire bilesenleri dogrudan ActivityLog::create cagirmaz,
 * bunu cagirir; boylece hangi alanin nasil doldurulacagi tek yerde kalir.
 */
class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(
        string $action,
        ?Model $subject = null,
        ?string $description = null,
        array $meta = [],
    ): ActivityLog {
        $user = Auth::user();

        return ActivityLog::create([
            'user_id' => $user?->id,
            'actor_role' => $user?->role->value,
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'meta' => $meta !== [] ? $meta : null,
            'ip' => Request::ip(),
            'user_agent' => Str::limit(Request::userAgent() ?? '', 250, ''),
        ]);
    }
}
