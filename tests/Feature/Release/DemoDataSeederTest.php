<?php

namespace Tests\Feature\Release;

use App\Enums\ClientMembershipStatus;
use App\Enums\ClientStatus;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogSet;
use Carbon\Carbon;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Staging sample data (DemoDataSeeder): realistic, rule-abiding, never in production. */
class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_seeds_data_for_every_screen_through_the_business_rules(): void
    {
        $admin = $this->adminUser();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(24, Client::count());
        $this->assertSame(2, Client::where('status', ClientStatus::Inactive->value)->count());
        $this->assertSame($admin->id, (int) Client::first()->created_by);

        foreach ([ClientMembershipStatus::Active, ClientMembershipStatus::ExpiringSoon, ClientMembershipStatus::Expired, ClientMembershipStatus::None] as $status) {
            $this->assertGreaterThan(0, Client::withMembershipStatus($status)->count(), "No client is {$status->value}");
        }
        $this->assertTrue(Membership::where('source', Membership::SOURCE_RENEWAL)->exists());
        $this->assertSame(Membership::count(), PaymentRecord::whereNotNull('membership_id')->count());

        $this->assertSame(24, BodyAssessment::where('is_initial', true)->count());
        $this->assertGreaterThan(24, BodyAssessment::count());

        $this->assertSame(2, TrainerProfile::count());
        $this->assertTrue(User::where('email', DemoDataSeeder::MARKER_EMAIL)->first()->hasRole(TrainerProfile::ROLE));
        $this->assertSame(6, TrainingGroup::first()->currentMembers()->count());

        $past = TrainingSession::where('session_date', '<', now('America/Jamaica')->format('Y-m-d'))->get();
        $this->assertNotEmpty($past);
        $this->assertTrue($past->every(fn ($s) => $s->status === TrainingSession::STATUS_COMPLETED));
        $this->assertTrue(TrainingSession::where('status', TrainingSession::STATUS_SCHEDULED)->exists());
        $this->assertGreaterThan(5, WorkoutLog::count());
        $this->assertTrue(WorkoutLogSet::where('is_completed', true)->exists());

        $this->assertTrue(FinanceTransaction::where('type', 'income')->exists());
        $this->assertTrue(FinanceTransaction::where('type', 'expense')->exists());

        $this->assertFalse(Auth::check());
    }

    public function test_a_second_run_adds_nothing(): void
    {
        $this->adminUser();
        $this->seed(DemoDataSeeder::class);
        $counts = [Client::count(), Membership::count(), WorkoutLog::count(), FinanceTransaction::count()];

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($counts, [Client::count(), Membership::count(), WorkoutLog::count(), FinanceTransaction::count()]);
    }

    public function test_works_at_the_end_of_a_long_month(): void
    {
        Carbon::setTestNow('2027-03-31 15:00:00');
        $this->adminUser();

        $this->seed(DemoDataSeeder::class);

        $this->assertGreaterThan(0, Client::withMembershipStatus(ClientMembershipStatus::ExpiringSoon)->count());
    }

    public function test_refuses_to_run_in_production(): void
    {
        $this->adminUser();
        $this->app['env'] = 'production';

        try {
            (new DemoDataSeeder())->run();
            $this->fail('The seeder ran in production.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertSame(0, Client::count());
    }

    public function test_needs_an_admin_user(): void
    {
        $this->expectException(\RuntimeException::class);

        (new DemoDataSeeder())->run();
    }

    public function test_the_main_pages_load_with_the_demo_data(): void
    {
        $admin = $this->adminUser();
        $this->seed(DemoDataSeeder::class);
        $client = Client::first();
        $group = TrainingGroup::first();

        foreach ([
            '/', '/clients', "/clients/{$client->id}", "/clients/{$client->id}/progress",
            '/memberships', '/memberships/overview', '/finance', '/reports/financial',
            '/reports/memberships', '/reports/training', '/trainers', "/training-groups/{$group->id}",
            '/routines', '/schedule', '/audit-log',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $trainer = User::where('email', DemoDataSeeder::MARKER_EMAIL)->first();
        $this->actingAs($trainer)->get('/')->assertOk()->assertSee($client->name);
    }
}
