<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "Bu kisi bu hafta icin formu cevapladi" kaydi.
 *
 * Kac saat verdigini TUTMUYOR - o bilgi staff_availabilities'te.
 * Burada tutulan tek sey sorunun cevaplanmis olmasi, cunku "hic
 * musait degilim" de gecerli bir cevap ve geride hic satir
 * birakmiyor.
 */
class StaffWeekResponse extends Model
{
    protected $fillable = ['work_week_id', 'user_id', 'responded_at'];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    /** Cevabi yazar; ayni hafta icin ikinci kez cagrilirsa gunceller. */
    public static function record(int $workWeekId, int $userId): self
    {
        return static::updateOrCreate(
            ['work_week_id' => $workWeekId, 'user_id' => $userId],
            ['responded_at' => now()],
        );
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
