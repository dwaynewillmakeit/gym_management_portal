<?php

namespace Tests\Feature;

use App\Livewire\User\All as UserList;
use App\Models\User;
use App\Support\Audit\AuditTrail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Users, Roles, Audit Log and Settings redesign (Stitch part 6, C102, R64). */
class AdminScreensRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pills_follow_permissions(): void
    {
        $this->actingAs($this->userWithPermissions('view user accounts'))->get('/users')->assertOk()
            ->assertDontSee('Administration sections');

        $this->actingAs($this->userWithPermissions('view user accounts', 'manage roles'))->get('/users')->assertOk()
            ->assertSee('Administration sections')
            ->assertSee('active" href="' . route('users.all') . '"', false)
            ->assertSee(route('roles.all'), false)
            ->assertDontSee(route('audit.index'), false);

        $this->actingAs($this->adminUser())->get('/roles')->assertOk()
            ->assertSeeInOrder(['Settings', 'Audit Log', 'Users', 'Roles']);
    }

    public function test_users_list_counts_status_filter_and_roles(): void
    {
        $admin = $this->adminUser();
        $role = Role::create(['name' => 'Front Desk', 'guard_name' => 'web']);
        User::factory()->create(['name' => 'Desk Dana'])->assignRole($role);
        User::factory()->create(['name' => 'Gone Gary', 'is_active' => false]);
        $total = User::count();

        Livewire::actingAs($admin)->test(UserList::class)
            ->assertViewHas('counts', ['total' => $total, 'active' => $total - 1])
            ->assertSee('Desk Dana')->assertSee('Front Desk')->assertSee('Gone Gary')
            ->set('statusFilter', 'disabled')
            ->assertSee('Gone Gary')->assertDontSee('Desk Dana')
            ->set('statusFilter', 'active')
            ->assertSee('Desk Dana')->assertDontSee('Gone Gary');
    }

    public function test_roles_list_shows_assigned_user_counts(): void
    {
        $role = Role::create(['name' => 'Coaches', 'guard_name' => 'web']);
        User::factory()->count(2)->create()->each->assignRole($role);

        $this->actingAs($this->adminUser())->get('/roles')->assertOk()
            ->assertSee('Roles &amp; Permissions', false)
            ->assertSee('2 users ·')
            ->assertSee('Always has every permission');
    }

    public function test_audit_log_header_count_and_phone_cards(): void
    {
        $admin = $this->adminUser();
        AuditTrail::record('roles_changed', $admin, ['roles' => []], ['roles' => ['Admin']]);

        $this->actingAs($admin)->get('/audit-log')->assertOk()
            ->assertSee('Administration sections')
            ->assertSee('Dates, record type and ID')
            ->assertSee('audit-changes-', false)
            ->assertSee('-phone"', false);
    }
}
