<?php

namespace Tests\Feature\Authorization;

use App\Http\Livewire\Role\All;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_without_manage_roles_cannot_use_the_roles_component(): void
    {
        $user = $this->userWithPermissions('view user accounts', 'assign roles');

        Livewire::actingAs($user)->test(All::class)->assertForbidden();
    }

    public function test_role_manager_can_create_a_role_and_set_its_permissions(): void
    {
        $manager = $this->userWithPermissions('manage roles');

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditRoleModal')
            ->set('role.name', 'Trainer')
            ->call('saveRole')
            ->assertHasNoErrors();

        $trainer = Role::findByName('Trainer');

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAssignPermissionModal', $trainer->id)
            ->set('selectedPermissions', ['view clients', 'view progress reports', 'made up permission'])
            ->call('assignPermissions')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing(
            ['view clients', 'view progress reports'],
            $trainer->fresh()->permissions->pluck('name')->all()
        );
    }

    public function test_role_names_must_be_unique(): void
    {
        $manager = $this->userWithPermissions('manage roles');

        Livewire::actingAs($manager)->test(All::class)
            ->call('openAddEditRoleModal')
            ->set('role.name', 'Admin')
            ->call('saveRole')
            ->assertHasErrors('role.name');
    }

    public function test_nobody_can_rename_or_change_the_admin_role_not_even_an_admin(): void
    {
        $admin = $this->adminUser();
        $adminRole = Role::findByName('Admin');

        Livewire::actingAs($admin)->test(All::class)
            ->call('openAddEditRoleModal', $adminRole->id)
            ->assertForbidden();

        Livewire::actingAs($admin)->test(All::class)
            ->call('openAssignPermissionModal', $adminRole->id)
            ->assertForbidden();

        $this->assertTrue($adminRole->fresh()->hasPermissionTo('manage roles'));
    }
}
