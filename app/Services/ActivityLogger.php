<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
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
        ?User $actor = null,
        bool $anonymous = false,
    ): ActivityLog {
        /*
         * $anonymous: kaydi KIMSEYE baglamadan yaz.
         *
         * actor: null gecmek yetmez - o "oturumdaki kullaniciyi kullan"
         * demektir. Anonim geri bildirimde bu, kaydi zaman damgasiyla
         * eslestirerek yazani bulmayi mumkun kilardi. IP ve tarayici
         * bilgisi de ayni sebeple yazilmaz; ikisi de kimlige goturur.
         */
        if ($anonymous) {
            return ActivityLog::create([
                'user_id' => null,
                'actor_role' => null,
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'description' => $description,
                'meta' => $meta !== [] ? $meta : null,
                'ip' => null,
                'user_agent' => null,
            ]);
        }

        // Servisler HTTP istegi disindan da calisabilir (cron, konsol komutu).
        // O yuzden islemi yapan kullanici acikca gecilebilir; gecilmezse
        // oturumdaki kullaniciya dusulur.
        $user = $actor ?? Auth::user();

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
