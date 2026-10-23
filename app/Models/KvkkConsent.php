<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Versiyonlu acik riza kaydi.
 *
 * Aydinlatma metni degistiginde config('espor.kvkk_version') artirilir;
 * eski surume verilmis onay yeni metin icin gecerli sayilmaz ve
 * kullanicidan yeniden onay istenir.
 */
class KvkkConsent extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'version', 'consented_at', 'ip', 'user_agent'];

    protected function casts(): array
    {
        return ['consented_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
