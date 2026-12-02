<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_creates_permissions_admin_role_and_admin_user(): void
    {
        config([
            'seeding.admin.email' => 'admin@example.test',
            'seeding.admin.password' => 'a-long-test-password',
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(count(PermissionSeeder::PERMISSIONS), Permission::count());
        $this->assertTrue(Role::findByName('Admin')->hasPermissionTo('view clients'));

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole('Admin'));
        $this->assertTrue(Hash::check('a-long-test-password', $admin->password));
    }

    public function test_seeding_outside_local_does_not_create_fake_users(): void
    {
        config(['seeding.admin.email' => 'admin@example.test', 'seeding.admin.password' => 'a-long-test-password']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
    }

    public function test_seeding_twice_is_safe_and_keeps_the_admin_password(): void
    {
        config(['seeding.admin.email' => 'admin@example.test', 'seeding.admin.password' => 'first-password-123']);
        $this->seed(DatabaseSeeder::class);

        config(['seeding.admin.password' => 'second-password-456']);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(count(PermissionSeeder::PERMISSIONS), Permission::count());
        $this->assertSame(2, Role::count()); // Admin and Trainer
        $this->assertTrue(Hash::check('first-password-123', User::first()->password));
    }

    public function test_admin_user_is_skipped_when_no_email_is_configured(): void
    {
        config(['seeding.admin.email' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::count());
        $this->assertSame(count(PermissionSeeder::PERMISSIONS), Permission::count());
    }
}
