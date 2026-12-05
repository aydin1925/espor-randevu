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
        $normalized = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

        $setting = static::where('key', $key)->first();

        if ($setting) {
            $setting->update(['value' => $normalized]);

            return;
        }

        /*
         * Anahtar tabloda yoksa eskiden bu cagri SESSIZCE hicbir sey
         * yapmiyordu: where()->update() sifir satir gunceller, hata
         * vermez. Yani yeni bir ayar ekleyip seeder'i canlida calistirmayi
         * unutmak "kaydedildi" diyen ama hicbir sey kaydetmeyen bir ekran
         * demekti. Satir yoksa olusturuluyor.
         */
        static::create([
            'key' => $key,
            'value' => $normalized,
            'type' => match (true) {
                is_bool($value) => 'bool',
                is_int($value) => 'int',
                default => 'string',
            },
        ]);
    }

    /**
     * Bir grubun tum degerleri, TEK sorguda: ['contact_email' => '...'].
     *
     * Footer bes ayri Setting::get() cagirsaydi her sayfa gorunumunde bes
     * sorgu ederdi. Ayar sayisi arttikca o sayi da artardi; grup bazinda
     * okumak sabit tutuyor.
     *
     * @return array<string, mixed>
     */
    public static function allInGroup(string $group): array
    {
        return static::where('group', $group)
            ->get()
            ->mapWithKeys(fn (self $setting): array => [$setting->key => $setting->typedValue()])
            ->all();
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
