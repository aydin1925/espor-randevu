<?php

namespace App\Services;

use App\Enums\Ability;
use App\Enums\WorkWeekStatus;
use App\Models\StaffWeekResponse;
use App\Models\User;
use App\Models\WorkWeek;
use Carbon\CarbonImmutable;

/**
 * "Gelecek haftanin bos saatleri soruluyor mu, bu kisi cevapladi mi?"
 *
 * Soru panelin uc ayri yerinde soruluyor: girisi engelleyen
 * middleware, hatirlatma gonderen komut ve cizelge ekranindaki
 * "henuz girmeyenler" listesi. Ucu de BURAYA soruyor - tarih
 * aritmetigi uc yere kopyalansaydi biri degisince digerleri sessizce
 * yanlis cevap vermeye baslardi.
 */
class AvailabilityWindow
{
    /**
     * Hatirlatmanin gonderildigi saat (routes/console.php kullaniyor).
     *
     * Pencere bu SAATE bakarak acilmiyor - hatirlatmanin gercekten
     * gonderilmis olmasina bakiyor. Sabit burada duruyor ki
     * zamanlamanin tek bir beyani olsun.
     */
    public const OPENS_AT = '19:00';

    /**
     * Cevabi beklenen hafta: icinde bulunulan haftanin bir sonrasi.
     *
     * Kayit YARATMIYOR. Bu metot her panel isteginde calisiyor; her
     * istekte satir yaratmaya calismak hem gereksiz yazma hem de
     * kimsenin kullanmadigi haftalarin birikmesi demekti.
     */
    public function targetWeekStart(?CarbonImmutable $now = null): string
    {
        return WorkWeek::mondayOf(($now ?? CarbonImmutable::now())->addWeek())->toDateString();
    }

    public function targetWeek(?CarbonImmutable $now = null): ?WorkWeek
    {
        return WorkWeek::query()
            ->whereDate('starts_on', $this->targetWeekStart($now))
            ->first();
    }

    /**
     * Pencere acik mi?
     *
     * Acilis: hedef hafta icin hatirlatma GONDERILMIS olmasi
     * (shifts:remind, cuma 19:00).
     * Kapanis: hedef haftanin "toplaniyor" durumundan cikmasi, yani
     * taslagin uretilmesi (shifts:draft, pazar 18:00).
     *
     * Tetikleyici bilerek takvim degil VERI. "Cuma 19:00 gecti mi"
     * diye hesaplansaydi zamanlanmis gorev calismasa bile kilit
     * inerdi: kimse hatirlatma almadan panelden disari atilirdi.
     * Simdi mail gitmediyse kilit de yok.
     *
     * Kapanisin ikinci bir yolu daha var ve bu da bilerek: pazartesi
     * olunca hedef hafta bir ileri kayiyor ve yeni hedefin
     * hatirlatmasi henuz gonderilmemis oluyor; pencere kendiliginden
     * kapaniyor. Taslak uretimi hic calismasa bile kimse haftalarca
     * kilitli kalmiyor.
     */
    public function isOpen(?CarbonImmutable $now = null): bool
    {
        $week = $this->targetWeek($now);

        return $week !== null
            && $week->reminded_at !== null
            && $week->status === WorkWeekStatus::Collecting;
    }

    /** Kisi hedef hafta icin cevap verdi mi? */
    public function hasAnswered(User $user, ?CarbonImmutable $now = null): bool
    {
        $week = $this->targetWeek($now);

        if (! $week) {
            return false;
        }

        return StaffWeekResponse::query()
            ->where('work_week_id', $week->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Bu kisinin paneli bu an icin kilitli mi?
     *
     * Yetkisi olmayana sorulmuyor: ogrenci zaten panele giremiyor,
     * ama ileride bos saat bildirmesi beklenmeyen bir personel rolu
     * eklenirse o da kendiliginde disarida kaliyor.
     */
    public function blocks(?User $user, ?CarbonImmutable $now = null): bool
    {
        if (! $user || ! $user->hasAbility(Ability::DeclareAvailability)) {
            return false;
        }

        return $this->isOpen($now) && ! $this->hasAnswered($user, $now);
    }
}
