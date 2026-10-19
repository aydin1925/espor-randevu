<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Admin tarafindan degistirilebilen sistem ayarlari (anahtar-deger).
 * Kota, randevu suresi gibi degerler koda gomulmez, buradan okunur.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'label'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        return $setting->typedValue();
    }

    public static function put(string $key, mixed $value): void
    {
        static::where('key', $key)->update([
            'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
        ]);
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'int' => (int) $this->value,
            'bool' => (bool) $this->value,
            default => $this->value,
        };
    }
}
