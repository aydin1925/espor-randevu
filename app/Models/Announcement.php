<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'starts_at', 'ends_at', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Su anda yayinda olan duyurular.
     *
     * Tarih alanlari bos birakilabilir: starts_at yoksa "hemen basla",
     * ends_at yoksa "elle kaldirilana kadar surer". Yoneticinin her
     * duyuruda tarih girmek zorunda kalmamasi icin boyle.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** Yayin durumunu insanin okuyabilecegi hale getirir. */
    public function publishState(): string
    {
        if (! $this->is_active) {
            return 'Yayında değil';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Yayına girecek: '.$this->starts_at->format('d.m.Y H:i');
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Süresi doldu';
        }

        return $this->ends_at
            ? 'Yayında · '.$this->ends_at->format('d.m.Y H:i').' tarihine kadar'
            : 'Yayında';
    }
}
