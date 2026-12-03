<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AuditLog as AuditLogPage;
use App\Livewire\Role\All as Roles;
use App\Livewire\User\All as Users;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\FinanceTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** MVP 16 audit history (C80–C83, R56). */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function entries(string $event, string $type): \Illuminate\Support\Collection
    {
        return AuditLog::where('event', $event)->where('auditable_type', $type)->get();
    }

    public function test_record_create_update_and_delete_are_logged_with_user_and_values(): void
    {
        $staff = $this->userWithPermissions();
        $this->actingAs($staff);

        $client = Client::factory()->create(['name' => 'Audit Alice', 'telephone' => '8761234567']);
        $created = $this->entries('created', 'Client')->sole();
        $this->assertSame($staff->id, $created->user_id);
        $this->assertSame($client->id, $created->auditable_id);
        $this->assertSame('Audit Alice', $created->auditable_label);
        $this->assertSame('8761234567', $created->new_values['telephone']);
        $this->assertArrayNotHasKey('created_by', $created->new_values);

        $client->forceFill(['telephone' => '8769999999'])->save();
        $updated = $this->entries('updated', 'Client')->sole();
        $this->assertSame(['telephone' => '8761234567'], $updated->old_values);
        $this->assertSame(['telephone' => '8769999999'], $updated->new_values);

        // Saving without real changes adds nothing.
        $client->save();
        $this->assertCount(1, $this->entries('updated', 'Client'));

        $entry = FinanceTransaction::factory()->create(['description' => 'Light bill']);
        $entry->delete(); // soft delete
        $deleted = $this->entries('deleted', 'FinanceTransaction')->sole();
        $this->assertSame('Light bill', $deleted->old_values['description']);
        $this->assertSame($staff->id, $deleted->user_id);
    }

    public function test_passwords_are_never_stored(): void
    {
        $admin = $this->userWithPermissions('view user accounts', 'add user accounts', 'edit user accounts');

        Livewire::actingAs($admin)->test(Users::class)
            ->call('openAddEditUserModal')
            ->set('form.name', 'New Staff')
            ->set('form.email', 'new.staff@example.test')
            ->set('form.password', 'a-long-password-123')
            ->call('save')
            ->assertHasNoErrors();

        $created = $this->entries('created', 'User')->last();
        $this->assertSame('[hidden]', $created->new_values['password']);

        $user = User::where('email', 'new.staff@example.test')->firstOrFail();
        $user->password = 'another-long-password';
        $user->save();
        $this->assertSame(['password' => '[hidden]'], $this->entries('updated', 'User')->last()->new_values);

        $this->assertStringNotContainsString('a-long-password-123', AuditLog::all()->toJson());
        $this->assertStringNotContainsString('$2y$', AuditLog::all()->toJson());
    }

    public function test_logins_logouts_and_failed_logins_are_logged(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.test']);

        $this->post('/login', ['email' => 'staff@example.test', 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $failed = AuditLog::where('event', 'login_failed')->sole();
        $this->assertNull($failed->user_id);
        $this->assertSame($user->id, $failed->auditable_id);
        $this->assertSame(['email' => 'staff@example.test'], $failed->new_values);

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'whatever'])->assertSessionHasErrors('email');
        $this->assertNull(AuditLog::where('event', 'login_failed')->latest('id')->first()->auditable_id);

        $this->post('/login', ['email' => 'staff@example.test', 'password' => 'password'])->assertRedirect();
        $this->assertSame($user->id, AuditLog::where('event', 'login')->sole()->user_id);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertSame($user->id, AuditLog::where('event', 'logout')->sole()->user_id);

        $this->assertStringNotContainsString('wrong-password', AuditLog::all()->toJson());
    }

    public function test_role_and_permission_changes_are_logged(): void
    {
        $manager = $this->userWithPermissions('manage roles', 'view user accounts', 'assign roles');

        Livewire::actingAs($manager)->test(Roles::class)
            ->call('openAddEditRoleModal')->set('name', 'Front desk')->call('saveRole');
        $role = Role::findByName('Front desk');
        $this->assertSame(['name' => 'Front desk'], $this->entries('role_created', 'Role')->sole()->new_values);

        Livewire::actingAs($manager)->test(Roles::class)
            ->call('openAddEditRoleModal', $role->id)->set('name', 'Reception')->call('saveRole');
        $renamed = $this->entries('role_renamed', 'Role')->sole();
        $this->assertSame(['name' => 'Front desk'], $renamed->old_values);
        $this->assertSame(['name' => 'Reception'], $renamed->new_values);

        Livewire::actingAs($manager)->test(Roles::class)
            ->call('openAssignPermissionModal', $role->id)->set('selectedPermissions', ['view clients'])->call('assignPermissions');
        $this->assertSame(['permissions' => ['view clients']], $this->entries('permissions_changed', 'Role')->sole()->new_values);

        $target = User::factory()->create();
        Livewire::actingAs($manager)->test(Users::class)
            ->call('openRolesModal', $target->id)->set('assignedRoles', ['Reception'])->call('assignRolesToUser');
        $changed = $this->entries('roles_changed', 'User')->sole();
        $this->assertSame($target->id, $changed->auditable_id);
        $this->assertSame(['roles' => []], $changed->old_values);
        $this->assertSame(['roles' => ['Reception']], $changed->new_values);
        $this->assertSame($manager->id, $changed->user_id);
    }

    public function test_audit_page_needs_the_permission_and_filters_entries(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/audit-log')->assertForbidden();
        Livewire::actingAs($this->userWithPermissions('view clients'))->test(AuditLogPage::class)->assertForbidden();

        $viewer = $this->userWithPermissions('view audit log');
        $this->actingAs($viewer);
        Client::factory()->create(['name' => 'Filter Fiona']);
        FinanceTransaction::factory()->create(['description' => 'Water bill']);

        $this->get('/audit-log')->assertOk()->assertSee('Audit Log')->assertSee('Filter Fiona')->assertSee('Water bill');

        Livewire::actingAs($viewer)->test(AuditLogPage::class)
            ->set('typeFilter', 'Client')
            ->assertSee('Filter Fiona')
            ->assertDontSee('Water bill')
            ->set('typeFilter', '')
            ->set('eventFilter', 'deleted')
            ->assertSee('No entries match these filters.');
    }

    public function test_menu_shows_administration_links_by_permission(): void
    {
        $this->actingAs($this->userWithPermissions('view clients'))->get('/')->assertDontSee('Administration');
        $this->actingAs($this->userWithPermissions('view audit log'))->get('/')
            ->assertSee('Administration')->assertSee('Audit Log')->assertDontSee('href="http://localhost/settings"', false);
    }
}
