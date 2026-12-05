<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Livewire\Admin\Users\Index;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role, array $overrides = []): User
    {
        return User::factory()->create(['role' => $role, ...$overrides]);
    }

    public function test_only_admins_and_above_reach_the_screen(): void
    {
        $this->actingAs($this->user(UserRole::Student))->get('/panel/kullanicilar')->assertForbidden();
        $this->actingAs($this->user(UserRole::Moderator))->get('/panel/kullanicilar')->assertForbidden();
        $this->actingAs($this->user(UserRole::Admin))->get('/panel/kullanicilar')->assertOk();
        $this->actingAs($this->user(UserRole::SuperAdmin))->get('/panel/kullanicilar')->assertOk();
    }

    public function test_admin_can_promote_a_student_to_moderator(): void
    {
        $admin = $this->user(UserRole::Admin);
        $student = $this->user(UserRole::Student, ['name' => 'Deneme Öğrenci']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('changeRole', $student->id, UserRole::Moderator->value)
            ->assertHasNoErrors();

        $this->assertSame(UserRole::Moderator, $student->fresh()->role);
    }

    /** Iki tarafli kontrol: yonetici kendi seviyesine kimseyi cikaramaz. */
    public function test_admin_cannot_promote_anyone_to_admin(): void
    {
        $admin = $this->user(UserRole::Admin);
        $moderator = $this->user(UserRole::Moderator);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('changeRole', $moderator->id, UserRole::Admin->value)
            ->assertForbidden();

        $this->assertSame(UserRole::Moderator, $moderator->fresh()->role);
    }

    public function test_admin_cannot_touch_another_admin(): void
    {
        $admin = $this->user(UserRole::Admin);
        $peer = $this->user(UserRole::Admin);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('changeRole', $peer->id, UserRole::Student->value)
            ->assertForbidden();

        $this->assertSame(UserRole::Admin, $peer->fresh()->role);
    }

    public function test_nobody_can_change_their_own_role(): void
    {
        $super = $this->user(UserRole::SuperAdmin);

        Livewire::actingAs($super)
            ->test(Index::class)
            ->call('changeRole', $super->id, UserRole::Student->value)
            ->assertForbidden();

        $this->assertSame(UserRole::SuperAdmin, $super->fresh()->role);
    }

    public function test_superadmin_can_create_an_admin_but_not_another_superadmin(): void
    {
        $super = $this->user(UserRole::SuperAdmin);
        $moderator = $this->user(UserRole::Moderator);

        Livewire::actingAs($super)
            ->test(Index::class)
            ->call('changeRole', $moderator->id, UserRole::Admin->value);

        $this->assertSame(UserRole::Admin, $moderator->fresh()->role);

        Livewire::actingAs($super)
            ->test(Index::class)
            ->call('changeRole', $moderator->id, UserRole::SuperAdmin->value)
            ->assertForbidden();

        $this->assertSame(UserRole::Admin, $moderator->fresh()->role);
    }

    public function test_role_change_is_written_to_the_activity_log(): void
    {
        $admin = $this->user(UserRole::Admin);
        $student = $this->user(UserRole::Student);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('changeRole', $student->id, UserRole::Moderator->value);

        $log = ActivityLog::where('action', 'user.role_changed')->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($student->id, $log->subject_id);
        $this->assertSame('student', $log->meta['from']);
        $this->assertSame('moderator', $log->meta['to']);
    }

    public function test_admin_can_suspend_and_reactivate_a_moderator(): void
    {
        $admin = $this->user(UserRole::Admin);
        $moderator = $this->user(UserRole::Moderator);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('toggleSuspend', $moderator->id);

        $this->assertFalse($moderator->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('toggleSuspend', $moderator->id);

        $this->assertTrue($moderator->fresh()->is_active);
    }

    public function test_nobody_can_suspend_themselves(): void
    {
        $super = $this->user(UserRole::SuperAdmin);

        Livewire::actingAs($super)
            ->test(Index::class)
            ->call('toggleSuspend', $super->id)
            ->assertForbidden();

        $this->assertTrue($super->fresh()->is_active);
    }

    public function test_search_finds_a_student_by_student_number(): void
    {
        $admin = $this->user(UserRole::Admin);
        $this->user(UserRole::Student, ['name' => 'Aranan Kişi', 'student_no' => '210101099']);
        $this->user(UserRole::Student, ['name' => 'Başka Kişi', 'student_no' => '210101011']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->set('scope', 'student')
            ->set('search', '210101099')
            ->assertSee('Aranan Kişi')
            ->assertDontSee('Başka Kişi');
    }

    public function test_staff_scope_does_not_list_students(): void
    {
        $admin = $this->user(UserRole::Admin, ['name' => 'Yönetici Kişi']);
        $this->user(UserRole::Student, ['name' => 'Öğrenci Kişi']);

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->assertSee('Yönetici Kişi')
            ->assertDontSee('Öğrenci Kişi');
    }
}
