<?php

namespace App\Models;

use App\Enums\WorkWeekStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bir calisma haftasi: pazartesiden pazara.
 *
 * Hafta kimligi baslangic tarihi. "Bu hafta" ve "gelecek hafta" gibi
 * kavramlar burada tek yerde hesaplaniyor; ekranlar kendi hafta
 * aritmetigini yapmiyor, cunku haftanin pazartesi mi pazar mi
 * basladigi iki yerde farkli yazilirsa fark aylarca gorunmez.
 *
 * @property-read Collection<int, StaffAvailability> $availabilities
 * @property-read Collection<int, ShiftAssignment> $assignments
 */
class WorkWeek extends Model
{
    protected $fillable = ['starts_on', 'status', 'reminded_at', 'generated_at', 'published_at', 'published_by'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'status' => WorkWeekStatus::class,
            'reminded_at' => 'datetime',
            'generated_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    // ------------------------------------------------------- hafta hesabi

    /** Verilen gunun icinde bulundugu haftanin pazartesisi. */
    public static function mondayOf(CarbonImmutable|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * O haftanin kaydi; yoksa olusturulur.
     *
     * Hafta kaydi ihtiyac aninda dogar: ilk kisi musaitlik ekranini
     * actiginda ya da zamanlanmis gorev taslagi hazirladiginda. Boylece
     * kimsenin kullanmadigi haftalar icin bos satir birikmiyor.
     *
     * firstOrCreate KULLANILMIYOR: starts_on tarih olarak cast
     * ediliyor ve surucu kolona saatiyle birlikte yaziyor
     * ('2027-01-11 00:00:00'). firstOrCreate'in uretecegi
     * "where starts_on = '2027-01-11'" sorgusu var olan satiri
     * bulamaz ve ayni haftayi ikinci kez yazmaya kalkardi; tekil
     * kisit da bunu teknik bir hata olarak dondururdu. whereDate
     * iki bicimi de buluyor - projede ayni sebeple baska yerlerde
     * de whereDate kullaniliyor.
     */
    public static function forWeekOf(CarbonImmutable|string $date): self
    {
        $monday = static::mondayOf($date)->toDateString();

        return static::query()->whereDate('starts_on', $monday)->first()
            ?? static::create(['starts_on' => $monday, 'status' => WorkWeekStatus::Collecting]);
    }

    public function endsOn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->starts_on)->addDays(6);
    }

    /**
     * Haftanin yedi gunu, 'Y-m-d' olarak.
     *
     * @return array<int, string>
     */
    public function dates(): array
    {
        $monday = CarbonImmutable::parse($this->starts_on);

        return array_map(
            fn (int $i): string => $monday->addDays($i)->toDateString(),
            range(0, 6),
        );
    }

    public function covers(string $date): bool
    {
        return in_array($date, $this->dates(), true);
    }

    public function isPublished(): bool
    {
        return $this->status === WorkWeekStatus::Published;
    }

    public function label(): string
    {
        $monday = CarbonImmutable::parse($this->starts_on);

        return $monday->translatedFormat('d F').' – '.$this->endsOn()->translatedFormat('d F Y');
    }

    // --------------------------------------------------------- iliskiler

    /** @return HasMany<StaffAvailability, $this> */
    public function availabilities(): HasMany
    {
        return $this->hasMany(StaffAvailability::class);
    }

    /** @return HasMany<ShiftAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class);
    }

    /** @return HasMany<StaffWeekResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(StaffWeekResponse::class);
    }

    /** @return HasMany<ShiftSwapRequest, $this> */
    public function swapRequests(): HasMany
    {
        return $this->hasMany(ShiftSwapRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    // ------------------------------------------------------------ kapsam

    /**
     * Verilen gunu kapsayan YAYINLANMIS hafta.
     *
     * Musaitlik servisi bunu soruyor: cizelge ancak yayindaysa randevu
     * saatlerini daraltiyor. Taslak bir cizelge kimseyi baglamaz.
     *
     * @param  Builder<WorkWeek>  $query
     * @return Builder<WorkWeek>
     */
    public function scopePublishedCovering(Builder $query, string $date): Builder
    {
        return $query
            ->where('status', WorkWeekStatus::Published)
            ->whereDate('starts_on', static::mondayOf($date)->toDateString());
    }
}
