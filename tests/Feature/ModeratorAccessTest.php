<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Moderatorun panel ekranlarina gercek erisimi.
 *
 * RolePermissionTest tabloyu sabitliyor; bu dosya tablonun EKRANLARA
 * yansidigini olcuyor. Ikisi ayri sey: tablo dogru olup bir bilesen
 * yanlis kapiya bagli olabilir - nitekim bu is sirasinda dort ekranin
 * "personel misin" diye odunc bir kapi kullandigi boyle bulundu.
 *
 * Olcum HTTP seviyesinden yapiliyor, bilesen uzerinden degil: gercek
 * bir kullanicinin yolu middleware'den de geciyor ve asil onemli olan
 * o yolun kapali olmasi.
 */
class ModeratorAccessTest extends TestCase
{
    use RefreshDatabase;

    /** Moderatorun acabildigi ekranlar. */
    private const OPEN_TO_MODERATOR = [
        '/panel/randevular',
        '/panel/cihazlar',
        '/panel/takvim',
        '/panel/duyurular',
        '/panel/geri-bildirimler',
        '/panel/musaitlik',
        '/panel/cizelge',
    ];

    /** Yonetici ve ustune ait ekranlar. */
    private const ADMIN_ONLY = [
        '/panel/galeri',
        '/panel/kullanicilar',
    ];

    /**
     * Yalnizca super admin.
     *
     * Ayarlar ekrani kota ve saat kurallarini degistiriyor: yanlis bir
     * sayi butun randevu akisini sessizce durdurabilir. Yoneticinin
     * moderator atamasi geri alinabilir bir is, bu degil.
     */
    private const SUPERADMIN_ONLY = [
        '/panel/ayarlar',
    ];

    private function user(UserRole $role, bool $active = true): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => $active]);
    }

    public function test_moderator_can_open_the_screens_it_owns(): void
    {
        $moderator = $this->user(UserRole::Moderator);

        foreach (self::OPEN_TO_MODERATOR as $url) {
            $this->actingAs($moderator)->get($url)->assertOk();
        }
    }

    public function test_moderator_cannot_open_admin_screens(): void
    {
        $moderator = $this->user(UserRole::Moderator);

        foreach ([...self::ADMIN_ONLY, ...self::SUPERADMIN_ONLY] as $url) {
            $this->actingAs($moderator)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_open_every_panel_screen(): void
    {
        $admin = $this->user(UserRole::Admin);

        foreach ([...self::OPEN_TO_MODERATOR, ...self::ADMIN_ONLY] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    /** Yoneticinin de giremedigi yer var: sistem ayarlari. */
    public function test_admin_cannot_open_system_settings(): void
    {
        $admin = $this->user(UserRole::Admin);

        foreach (self::SUPERADMIN_ONLY as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
    }

    public function test_superadmin_can_open_every_panel_screen(): void
    {
        $superadmin = $this->user(UserRole::SuperAdmin);

        foreach ([...self::OPEN_TO_MODERATOR, ...self::ADMIN_ONLY, ...self::SUPERADMIN_ONLY] as $url) {
            $this->actingAs($superadmin)->get($url)->assertOk();
        }
    }

    public function test_student_cannot_open_any_panel_screen(): void
    {
        $student = $this->user(UserRole::Student);

        foreach ([...self::OPEN_TO_MODERATOR, ...self::ADMIN_ONLY, ...self::SUPERADMIN_ONLY] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
    }

    /**
     * Askiya alinmis moderator hicbir yere giremez. Kontrol iki yerde:
     * EnsureUserIsStaff middleware'i ve User::hasAbility. Ikisinin de
     * is_active'e bakmasi bilincli - biri atlanirsa digeri tutar.
     */
    public function test_suspended_moderator_is_locked_out(): void
    {
        $suspended = $this->user(UserRole::Moderator, active: false);

        foreach ([...self::OPEN_TO_MODERATOR, ...self::ADMIN_ONLY, ...self::SUPERADMIN_ONLY] as $url) {
            $this->actingAs($suspended)->get($url)->assertForbidden();
        }
    }

    /**
     * Askiya alinmis SUPER ADMIN de disarida kalir.
     *
     * Kendi hesabini askiya alamadigi icin bu ancak baska bir super
     * admin tarafindan yapilabilir; o zaman da gercekten kapali olmasi
     * gerekiyor. hasAbility icindeki is_active kontrolu rolden once
     * bakiyor, bu test onu sabitliyor.
     */
    public function test_suspended_superadmin_is_locked_out(): void
    {
        $suspended = $this->user(UserRole::SuperAdmin, active: false);

        foreach (self::SUPERADMIN_ONLY as $url) {
            $this->actingAs($suspended)->get($url)->assertForbidden();
        }
    }

    /** Menude moderatorun goremeyecegi ekranin adi da gorunmesin. */
    public function test_sidebar_hides_gallery_from_moderator(): void
    {
        $this->actingAs($this->user(UserRole::Moderator))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Randevular')
            ->assertDontSee('Galeri yönetimi');
    }

    public function test_sidebar_shows_gallery_to_admin(): void
    {
        $this->actingAs($this->user(UserRole::Admin))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Galeri yönetimi');
    }

    /**
     * Menudeki ad "Sistem ayarlari", duz "Ayarlar" degil.
     *
     * Kullanici menusunde zaten "Ayarlar" var (kisinin kendi profili);
     * ikisi ayni yazsa menude iki farkli yere giden ayni ad olurdu ve
     * bu testin assertDontSee'si de hep yanlis yere bakardi.
     */
    public function test_sidebar_hides_system_settings_from_admin(): void
    {
        $this->actingAs($this->user(UserRole::Admin))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Sistem ayarları');
    }

    public function test_sidebar_shows_system_settings_to_superadmin(): void
    {
        $this->actingAs($this->user(UserRole::SuperAdmin))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sistem ayarları');
    }
}
