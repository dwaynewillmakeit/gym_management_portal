<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Baseline: every page loads for an admin, and guests are sent to the login page.
 * Later phases add per-permission "allowed" and "forbidden" tests on top of this.
 */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(PermissionSeeder::class);

        return tap(User::factory()->create())->assignRole('Admin');
    }

    private function pages(Client $client): array
    {
        return [
            '/',
            '/clients',
            '/clients/create',
            "/clients/{$client->id}",
            "/clients/{$client->id}/edit",
            '/users',
            '/roles',
            '/change-password',
            '/memberships',
            '/memberships/overview',
            '/memberships/plans',
            '/memberships/purchase',
            "/memberships/purchase?client={$client->id}",
            // Added for the release smoke run (MVP 17): every top-level page since MVP 01.
            "/clients/{$client->id}/progress",
            '/finance',
            '/finance/income',
            '/finance/expenses',
            '/finance/categories',
            '/reports/financial',
            '/reports/memberships',
            '/reports/training',
            '/trainers',
            '/training-groups',
            '/exercises',
            '/exercises/lists',
            '/routines',
            '/schedule',
            '/audit-log',
            '/settings',
        ];
    }

    public function test_admin_can_load_every_page(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create();

        foreach ($this->pages($client) as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_client_profile_shows_client_details(): void
    {
        $admin = $this->admin();
        $client = Client::factory()->create(['name' => 'Jane Example']);

        $this->actingAs($admin)
            ->get("/clients/{$client->id}")
            ->assertOk()
            ->assertSee('Jane Example');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $client = Client::factory()->create();

        foreach ($this->pages($client) as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }
}
