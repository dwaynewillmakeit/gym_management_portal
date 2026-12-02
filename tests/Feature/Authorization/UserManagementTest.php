<?php

namespace Tests\Feature\Authorization;

use App\Livewire\User\All;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_use_user_management_without_view_permission(): void
    {
        $user = $this->userWithPermissions('add user accounts');

        Livewire::actingAs($user)->test(All::class)->assertForbidden();
    }

    public function test_cannot_create_users_without_add_permission(): void
    {
        $user = $this->userWithPermissions('view user accounts');

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditUserModal')
            ->assertForbidden();

        Livewire::actingAs($user)->test(All::class)
            ->set('form.name', 'Sneaky User')
            ->set('form.email', 'sneaky@example.test')
            ->set('form.password', 'a-long-password-123')
            ->call('save')
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.test']);
    }

    public function test_user_with_add_permission_creates_an_active_user(): void
    {
        $user = $this->userWithPermissions('view user accounts', 'add user accounts');

        Livewire::actingAs($user)->test(All::class)
            ->call('openAddEditUserModal')
            ->set('form.name', 'New Staff')
            ->set('form.email', 'new.staff@example.test')
            ->set('form.password', 'a-long-password-123')
            ->call('save')
            ->assertHasNoErrors();

        $created = User::where('email', 'new.staff@example.test')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertSame($user->id, (int) $created->created_by);
    }

    public function test_non_admin_cannot_grant_the_admin_role(): void
    {
        $manager = $this->userWithPermissions('view user accounts', 'assign roles');
        $staff = User::factory()->create();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openRolesModal', $staff->id)
            ->set('assignedRoles', ['Admin'])
            ->call('assignRolesToUser')
            ->assertForbidden();

        $this->assertFalse($staff->fresh()->hasRole('Admin'));
    }

    public function test_non_admin_can_assign_ordinary_roles(): void
    {
        Role::create(['name' => 'Front Desk', 'guard_name' => 'web']);
        $manager = $this->userWithPermissions('view user accounts', 'assign roles');
        $staff = User::factory()->create();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openRolesModal', $staff->id)
            ->set('assignedRoles', ['Front Desk', 'Not A Real Role'])
            ->call('assignRolesToUser')
            ->assertHasNoErrors();

        $this->assertSame(['Front Desk'], $staff->fresh()->getRoleNames()->all());
    }

    public function test_non_admin_cannot_edit_or_reassign_an_admin(): void
    {
        $manager = $this->userWithPermissions('view user accounts', 'edit user accounts', 'assign roles');
        $admin = $this->adminUser();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditUserModal', $admin->id)
            ->assertForbidden();

        Livewire::actingAs($manager)->test(All::class)
            ->call('openRolesModal', $admin->id)
            ->assertForbidden();
    }

    public function test_admin_cannot_disable_their_own_account(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)->test(All::class)
            ->call('openAddEditUserModal', $admin->id)
            ->set('form.isAccountActive', 'disable')
            ->call('save')
            ->assertHasErrors('form.isAccountActive');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $admin = $this->adminUser();

        Livewire::actingAs($admin)->test(All::class)
            ->call('openRolesModal', $admin->id)
            ->set('assignedRoles', [])
            ->call('assignRolesToUser')
            ->assertHasErrors('assignedRoles');

        $this->assertTrue($admin->fresh()->hasRole('Admin'));
    }

    public function test_admin_can_disable_another_user(): void
    {
        $admin = $this->adminUser();
        $staff = User::factory()->create();

        Livewire::actingAs($admin)->test(All::class)
            ->call('openAddEditUserModal', $staff->id)
            ->set('form.isAccountActive', 'disable')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse($staff->fresh()->is_active);
    }
}
