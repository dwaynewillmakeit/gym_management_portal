<?php

namespace Tests\Feature\Authorization;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Route-level checks: each page needs its own permission.
 */
class PageAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return [
            'clients list' => ['/clients', 'view clients'],
            'add client' => ['/clients/create', 'add clients'],
            'client profile' => ['/clients/{client}', 'view clients'],
            'edit client' => ['/clients/{client}/edit', 'edit clients'],
            'users' => ['/users', 'view user accounts'],
            'roles' => ['/roles', 'manage roles'],
            'finance summary' => ['/finance', 'view finance summary'],
            'other income' => ['/finance/income', 'view income'],
            'expenses' => ['/finance/expenses', 'view expenses'],
            'finance categories' => ['/finance/categories', 'manage finance categories'],
            'trainers' => ['/trainers', 'view trainers'],
            'training groups' => ['/training-groups', 'view training groups'],
            'exercises' => ['/exercises', 'view exercises'],
            'exercise lists' => ['/exercises/lists', 'manage exercises'],
            'routines' => ['/routines', 'manage routines'],
            'schedule' => ['/schedule', 'view training sessions'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_is_forbidden_without_its_permission(string $url, string $permission): void
    {
        $user = $this->userWithPermissions(); // no permissions at all
        $client = Client::factory()->create();

        $this->actingAs($user)
            ->get(str_replace('{client}', $client->id, $url))
            ->assertForbidden();
    }

    #[DataProvider('pages')]
    public function test_page_loads_with_its_permission(string $url, string $permission): void
    {
        $user = $this->userWithPermissions($permission);
        $client = Client::factory()->create();

        $this->actingAs($user)
            ->get(str_replace('{client}', $client->id, $url))
            ->assertOk();
    }

    public function test_dashboard_and_change_password_need_no_permission(): void
    {
        $user = $this->userWithPermissions();

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/change-password')->assertOk();
    }

    public function test_user_management_permission_does_not_open_roles_page(): void
    {
        $user = $this->userWithPermissions('view user accounts', 'add user accounts', 'edit user accounts', 'assign roles');

        $this->actingAs($user)->get('/roles')->assertForbidden();
    }

    public function test_removed_profile_and_api_routes_are_gone(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)->get('/profile')->assertNotFound();
        $this->actingAs($admin)->getJson('/api/user')->assertNotFound();
    }
}
