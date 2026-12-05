<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Sistem ayarlari: randevu kurallari ve iletisim bilgileri.
 *
 * Bu degerler settings tablosunda duruyordu ama hicbir ekrandan
 * degistirilemiyordu; kotayi 24'ten 6'ya cekmek icin veritabanina
 * girmek gerekiyordu. Ayari koda gomup "sonra bakariz" demek ile
 * veritabanina koyup ekranini yazmamak ayni yere cikiyor.
 *
 * Merkezin ana salteri (reservations_open) BURADA DEGIL, Takvim
 * ekraninda: onu moderator de cevirebilir, buraya ise yalnizca
 * super admin girebiliyor. Ayni tabloda olmalari onlari ayni
 * ekrana koymak icin sebep degil; yetkileri farkli.
 */
#[Title('Sistem ayarları')]
class Index extends Component
{
    use AuthorizesRequests;

    /** @var array<string, string> anahtar => formdaki deger */
    public array $values = [];

    public string $message = '';

    /**
     * Ekranda gorunen ayarlar ve dogrulama kurallari.
     *
     * Liste BURADAN geliyor, settings tablosunun tamamindan degil:
     * tabloya ileride eklenecek ve ekranda gosterilmemesi gereken bir
     * anahtar (ornegin ana salter) kendiliginden burada belirmiyor.
     *
     * @var array<string, array<int, string>>
     */
    private const RULES = [
        'daily_quota_hours' => ['required', 'integer', 'min:1', 'max:24'],
        'min_reservation_hours' => ['required', 'integer', 'min:1', 'max:24'],
        'max_reservation_hours' => ['required', 'integer', 'min:1', 'max:24'],
        'cancellation_deadline_hours' => ['required', 'integer', 'min:0', 'max:72'],
        'pending_expire_hours' => ['required', 'integer', 'min:1', 'max:168'],
        'min_staff_per_hour' => ['required', 'integer', 'min:1', 'max:10'],

        'contact_email' => ['nullable', 'email', 'max:120'],
        'contact_phone' => ['nullable', 'string', 'max:30'],
        'contact_instagram' => ['nullable', 'string', 'max:40', 'regex:/^@?[A-Za-z0-9._]+$/'],
        'contact_address' => ['nullable', 'string', 'max:200'],
        'footer_note' => ['nullable', 'string', 'max:200'],
    ];

    /**
     * Ayarin ne ise yaradigi degil, DEGISTIRILIRSE NE OLACAGI.
     *
     * Etiket zaten "gunluk en fazla saat" diyor; burada yazilan sey
     * sayiyi degistirmenin sonucu. Ayari degistiren kisi genellikle
     * sonucu merak ediyor, tanimi degil.
     *
     * @var array<string, string>
     */
    private const HINTS = [
        'daily_quota_hours' => 'Bir öğrencinin aynı gün toplam kaç saat randevusu olabilir. Düşürmek mevcut randevuları iptal etmez.',
        'min_reservation_hours' => 'Bundan kısa talep gönderilemez.',
        'max_reservation_hours' => 'Saat tahtasında bu sayıdan uzun aralık seçilemez.',
        'cancellation_deadline_hours' => 'Öğrenci randevudan bu kadar saat öncesine kadar kendi iptal edebilir; sonrasında merkezi aramak zorunda. 0 yazılırsa randevu başlayana kadar iptal edebilir.',
        'pending_expire_hours' => 'Kimse onaylamaz veya reddetmezse talep bu süre sonunda kendiliğinden düşer ve saatler boşalır. Zamanlanmış görev çalışmıyorsa bu süre işlemez.',
        'min_staff_per_hour' => 'Haftalık çizelge üretilirken her saate en az kaç nöbetçi yazılacağı. O saatte yeterince kişi boş değilse kaç kişi varsa o kadarı yazılır; hiç kimse yoksa saat kapalı kalır.',

        'contact_email' => 'Aydınlatma metninin altında görünür.',
        'contact_phone' => 'Öğrenci son iptal süresini kaçırdığında arayacağı numara.',
        'contact_instagram' => 'Başındaki @ gerekli değil.',
        'contact_address' => 'Merkezin binası ve kat bilgisi.',
        'footer_note' => 'Footer’ın en altındaki tek satır. Boş bırakılırsa hiç yazılmaz.',
    ];

    /** @var array<string, array<int, string>> grup => [baslik, aciklama] */
    private const GROUPS = [
        'reservation' => [
            'Randevu kuralları',
            'Öğrencinin ne kadar, ne zamana kadar randevu alabileceği',
        ],
        'contact' => [
            'İletişim bilgileri',
            'Aydınlatma metninin altında ve footer’da görünür',
        ],
    ];

    public function mount(): void
    {
        $this->authorize('settings.manage');

        foreach ($this->rows() as $key => $setting) {
            $this->values[$key] = (string) $setting->value;
        }
    }

    public function save(ActivityLogger $logger): void
    {
        $this->authorize('settings.manage');
        $this->message = '';

        $rows = $this->rows();

        $rules = [];
        $attributes = [];

        foreach (self::RULES as $key => $rule) {
            $rules['values.'.$key] = $rule;
            $attributes['values.'.$key] = mb_strtolower((string) ($rows[$key]->label ?? $key));
        }

        $this->validate($rules, attributes: $attributes);

        /*
         * Capraz kural: en kisa sure en uzundan buyuk olamaz.
         *
         * Tek tek bakildiginda ikisi de gecerli (1-24 arasi) ama birlikte
         * anlamsiz: hicbir sure iki kurali da gecemezdi ve randevu ekrani
         * sessizce hicbir saati kabul etmez hale gelirdi.
         */
        $min = (int) ($this->values['min_reservation_hours'] ?? 0);
        $max = (int) ($this->values['max_reservation_hours'] ?? 0);

        if ($min > $max) {
            $this->addError(
                'values.min_reservation_hours',
                'En kısa randevu süresi, en uzun süreden büyük olamaz.',
            );

            return;
        }

        $changed = [];

        foreach (self::RULES as $key => $rule) {
            $setting = $rows[$key] ?? null;

            if (! $setting) {
                continue;
            }

            $new = trim((string) ($this->values[$key] ?? ''));
            $old = (string) $setting->value;

            if ($new === $old) {
                continue;
            }

            Setting::put($key, $new);
            $changed[$key] = ['from' => $old, 'to' => $new];
        }

        if ($changed === []) {
            $this->message = 'Değişiklik yok, kaydedilecek bir şey bulunamadı.';

            return;
        }

        /*
         * Loga yalnizca DEGISENLER yaziliyor, formun tamami degil.
         * Her kayitta on satirin hepsini yazmak, kaydi "kim neyi
         * degistirdi" sorusuna cevap veremez hale getirirdi.
         */
        $logger->log(
            action: 'settings.updated',
            description: sprintf(
                '%d ayar degistirildi: %s',
                count($changed),
                implode(', ', array_keys($changed)),
            ),
            meta: ['changed' => $changed],
            actor: Auth::user(),
        );

        $this->message = count($changed) === 1
            ? '1 ayar kaydedildi.'
            : count($changed).' ayar kaydedildi.';
    }

    /**
     * Ekranda gosterilecek ayarlar, gruba gore.
     *
     * @return array<string, array{title: string, note: string, items: array<int, array<string, mixed>>}>
     */
    private function grouped(): array
    {
        $rows = $this->rows();
        $grouped = [];

        foreach (self::GROUPS as $group => [$title, $note]) {
            $items = [];

            foreach (self::RULES as $key => $rule) {
                $setting = $rows[$key] ?? null;

                if (! $setting || $setting->group !== $group) {
                    continue;
                }

                $items[] = [
                    'key' => $key,
                    'label' => (string) $setting->label,
                    'hint' => self::HINTS[$key] ?? '',
                    'numeric' => $setting->type === 'int',
                ];
            }

            if ($items === []) {
                continue;
            }

            $grouped[$group] = ['title' => $title, 'note' => $note, 'items' => $items];
        }

        return $grouped;
    }

    /**
     * Ekranin ilgilendigi ayar satirlari, anahtara gore.
     *
     * @return Collection<string, Setting>
     */
    private function rows(): Collection
    {
        /** @var Collection<string, Setting> $rows */
        $rows = Setting::whereIn('key', array_keys(self::RULES))->get()->keyBy('key');

        return $rows;
    }

    public function render(): View
    {
        $this->authorize('settings.manage');

        return view('livewire.admin.settings.index', [
            'groups' => $this->grouped(),
        ]);
    }
}
