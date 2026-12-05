<?php

namespace Tests\Feature;

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Yetki tablosunun bekcisi.
 *
 * Bu dosyanin isi kodun calisip calismadigini olcmek degil, TABLONUN
 * KENDISINI sabitlemek. Asagidaki diziler Aydin'in verdigi karari
 * birebir yaziyor; UserRole::abilities() icinde bir yetki yanlis role
 * kayarsa test kirmiziya duser. Yetki sessizce genislemesin diye
 * "sunu yapabilir" kadar "sunu yapamaz" da aciktan yazildi.
 */
class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    /** Moderatorun yapabildigi her sey - merkezin gunluk isleyisi. */
    private const MODERATOR = [
        Ability::DecideReservation,
        Ability::CancelReservation,
        Ability::ManageCalendar,
        Ability::DeclareAvailability,
        Ability::ToggleCenter,
        Ability::PublishAnnouncement,
        Ability::ModerateFeedback,
        Ability::UpdateDeviceStatus,
        Ability::ViewActivityLog,
    ];

    /** Yoneticinin moderatorden fazlasi. */
    private const ADMIN_EXTRA = [
        // Cizelgeyi yayinlamak butun ekibin haftasini baglar ve
        // randevu saatlerini daraltir; kendi bos saatini bildirmek
        // moderatorde, yayinlamak yoneticide.
        Ability::PublishSchedule,
        Ability::ManageGallery,
        Ability::CreateDevice,
        Ability::SuspendAccount,
        Ability::ManageModerators,
    ];

    /** Yalnizca super adminde olanlar. */
    private const SUPERADMIN_ONLY = [
        Ability::ManageAdmins,
        Ability::ManageSettings,
        Ability::DeleteDevice,
        Ability::ManageBackups,
    ];

    public function test_moderator_abilities_match_the_agreed_table(): void
    {
        $this->assertEqualsCanonicalizing(
            self::MODERATOR,
            UserRole::Moderator->abilities(),
        );
    }

    public function test_admin_is_moderator_plus_its_own_extras(): void
    {
        $this->assertEqualsCanonicalizing(
            [...self::MODERATOR, ...self::ADMIN_EXTRA],
            UserRole::Admin->abilities(),
        );
    }

    public function test_superadmin_has_every_ability(): void
    {
        $this->assertEqualsCanonicalizing(
            Ability::cases(),
            UserRole::SuperAdmin->abilities(),
        );
    }

    public function test_student_has_no_staff_ability(): void
    {
        $this->assertSame([], UserRole::Student->abilities());
        $this->assertFalse(UserRole::Student->isStaff());
    }

    public function test_every_role_except_student_reaches_the_panel(): void
    {
        $this->assertTrue(UserRole::Moderator->isStaff());
        $this->assertTrue(UserRole::Admin->isStaff());
        $this->assertTrue(UserRole::SuperAdmin->isStaff());
    }

    public function test_moderator_cannot_do_admin_or_superadmin_work(): void
    {
        foreach ([...self::ADMIN_EXTRA, ...self::SUPERADMIN_ONLY] as $ability) {
            $this->assertFalse(
                UserRole::Moderator->can($ability),
                "Moderator {$ability->value} yetkisine sahip olmamali.",
            );
        }
    }

    public function test_admin_cannot_do_superadmin_work(): void
    {
        foreach (self::SUPERADMIN_ONLY as $ability) {
            $this->assertFalse(
                UserRole::Admin->can($ability),
                "Yonetici {$ability->value} yetkisine sahip olmamali.",
            );
        }
    }

    /**
     * Askiya alinmis personel her seyi kaybeder. Kontrol tek kapida
     * (User::hasAbility) oldugu icin bu kural her yetki icin gecerli.
     */
    public function test_suspended_staff_loses_every_ability(): void
    {
        $suspended = User::factory()->create([
            'role' => UserRole::Admin,
            'is_active' => false,
        ]);

        foreach (Ability::cases() as $ability) {
            $this->assertFalse(
                $suspended->hasAbility($ability),
                "Askiya alinmis yonetici {$ability->value} yapabiliyor.",
            );
        }
    }

    public function test_assignable_roles_follow_the_hierarchy(): void
    {
        $this->assertSame([], UserRole::Student->assignableRoles());
        $this->assertSame([], UserRole::Moderator->assignableRoles());

        $this->assertSame(
            [UserRole::Student, UserRole::Moderator],
            UserRole::Admin->assignableRoles(),
        );

        // Super admin listesinde SuperAdmin yok: ikinci bir super admin
        // panelden degil .env uzerinden kurulur.
        $this->assertSame(
            [UserRole::Student, UserRole::Moderator, UserRole::Admin],
            UserRole::SuperAdmin->assignableRoles(),
        );
    }

    // ---------- UserPolicy: kim kime dokunabilir ----------

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_admin_can_manage_students_and_moderators(): void
    {
        $admin = $this->user(UserRole::Admin);

        $this->assertTrue($admin->can('manage', $this->user(UserRole::Student)));
        $this->assertTrue($admin->can('manage', $this->user(UserRole::Moderator)));
    }

    public function test_admin_cannot_touch_peers_or_superiors(): void
    {
        $admin = $this->user(UserRole::Admin);

        $this->assertFalse($admin->can('manage', $this->user(UserRole::Admin)));
        $this->assertFalse($admin->can('manage', $this->user(UserRole::SuperAdmin)));
    }

    /**
     * Son super admin kendi yetkisini elinden alip sistemi
     * kilitleyemesin diye kimse kendine dokunamiyor.
     */
    public function test_nobody_can_manage_themselves(): void
    {
        foreach (UserRole::cases() as $role) {
            $user = $this->user($role);
            $this->assertFalse($user->can('manage', $user), $role->value);
        }
    }

    /**
     * Iki tarafli kontrol: yonetici moderatore dokunabiliyor ama ona
     * yoneticilik VEREMIYOR - yoksa kendi seviyesine bir kisi daha
     * cikarabilirdi.
     */
    public function test_admin_cannot_promote_anyone_to_admin(): void
    {
        $admin = $this->user(UserRole::Admin);
        $moderator = $this->user(UserRole::Moderator);

        $this->assertTrue($admin->can('assignRole', [$moderator, UserRole::Student]));
        $this->assertFalse($admin->can('assignRole', [$moderator, UserRole::Admin]));
        $this->assertFalse($admin->can('assignRole', [$moderator, UserRole::SuperAdmin]));
    }

    public function test_superadmin_can_promote_to_admin_but_not_to_superadmin(): void
    {
        $super = $this->user(UserRole::SuperAdmin);
        $moderator = $this->user(UserRole::Moderator);

        $this->assertTrue($super->can('assignRole', [$moderator, UserRole::Admin]));
        $this->assertFalse($super->can('assignRole', [$moderator, UserRole::SuperAdmin]));
    }

    public function test_superadmin_cannot_touch_another_superadmin(): void
    {
        $super = $this->user(UserRole::SuperAdmin);

        $this->assertFalse($super->can('manage', $this->user(UserRole::SuperAdmin)));
    }

    public function test_only_moderator_managers_see_the_user_list(): void
    {
        $this->assertFalse($this->user(UserRole::Student)->can('viewAny', User::class));
        $this->assertFalse($this->user(UserRole::Moderator)->can('viewAny', User::class));
        $this->assertTrue($this->user(UserRole::Admin)->can('viewAny', User::class));
        $this->assertTrue($this->user(UserRole::SuperAdmin)->can('viewAny', User::class));
    }

    public function test_moderator_cannot_suspend_anyone(): void
    {
        $moderator = $this->user(UserRole::Moderator);

        $this->assertFalse($moderator->can('suspend', $this->user(UserRole::Student)));
    }
}
