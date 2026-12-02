<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * A staff user holding exactly the given permissions (and no role).
     */
    protected function userWithPermissions(string ...$permissions): User
    {
        $this->seed(PermissionSeeder::class);

        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    /**
     * Livewire test calls rethrow "record not found" instead of turning it
     * into a 404 response (real requests do get a 404).
     */
    protected function assertRecordNotFound(callable $callback): void
    {
        try {
            $callback();
        } catch (ModelNotFoundException $e) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected a ModelNotFoundException (404).');
    }

    protected function adminUser(): User
    {
        $this->seed(PermissionSeeder::class);

        return tap(User::factory()->create())->assignRole('Admin');
    }

    /**
     * Safety net: tests use RefreshDatabase, which drops every table.
     *
     * This runs right after the application boots and BEFORE traits such as
     * RefreshDatabase, so a wrong connection (for example a cached config
     * pointing at MySQL) stops the run before any table is touched.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $default = $this->app['config']->get('database.default');
        $database = $this->app['config']->get("database.connections.{$default}.database");

        if ($default !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests must run on in-memory SQLite (see phpunit.xml). Refusing to run against \"{$default}:{$database}\". "
                . 'If you ran "php artisan config:cache" locally, run "php artisan config:clear".'
            );
        }
    }
}
