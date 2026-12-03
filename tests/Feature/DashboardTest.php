<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\PaymentRecord;
use App\Models\TrainerProfile;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MVP 15 operational dashboard (C76–C79, R55) and the permission-filtered menu. */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-10 15:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_user_without_permissions_sees_the_greeting_and_empty_state(): void
    {
        $user = $this->userWithPermissions();

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Hi ' . $user->name)
            ->assertSee('Ask an administrator for access')
            ->assertDontSee("Today's schedule", false)
            ->assertDontSee('Expiring next')
            ->assertDontSee("This month's money", false)
            ->assertDontSee('Recent workout logs')
            ->assertDontSee('Add client');
    }

    public function test_quick_actions_follow_permissions(): void
    {
        $user = $this->userWithPermissions('add clients', 'add expenses');

        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('Add client')->assertSee('Record expense')
            ->assertDontSee('Sell membership')->assertDontSee('Record other income');
    }

    public function test_membership_card_needs_view_memberships(): void
    {
        $client = Client::factory()->create(['name' => 'Expiring Erin']);
        Membership::factory()->create([
            'client_id' => $client->id, 'plan_name' => 'Monthly',
            'start_date' => '2026-11-15', 'end_date' => '2026-12-12', 'warn_from_date' => '2026-12-08',
        ]);

        $this->actingAs($this->userWithPermissions('view clients'))->get('/')->assertOk()->assertDontSee('Expiring Erin');

        $this->actingAs($this->userWithPermissions('view memberships'))->get('/')->assertOk()
            ->assertSee('Expiring next')->assertSee('Expiring Erin')->assertSee('ends Dec 12');
    }

    public function test_money_card_shows_finance_summary_figures_and_no_payment_list(): void
    {
        PaymentRecord::factory()->create(['amount' => 12345.67, 'date_paid' => '2026-12-05']);
        FinanceTransaction::factory()->create(['amount' => '2000.00', 'occurred_on' => '2026-12-06']);

        $this->actingAs($this->userWithPermissions('view payment records', 'view clients'))->get('/')->assertOk()
            ->assertDontSee('12,345.67')->assertDontSee("This month's money", false);

        $this->actingAs($this->userWithPermissions('view finance summary'))->get('/')->assertOk()
            ->assertSee("This month's money", false)
            ->assertSee('12,345.67')
            ->assertSee('2,000.00')
            ->assertSee('10,345.67');
    }

    public function test_trainer_sees_only_their_own_sessions_with_log_buttons(): void
    {
        $trainer = $this->userWithPermissions('view assigned clients', 'view training sessions', 'view workout logs', 'manage workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $trainer->id]);
        $client = Client::factory()->create(['name' => 'Assigned Ann']);
        ClientTrainerAssignment::factory()->create(['client_id' => $client->id, 'trainer_profile_id' => $profile->id]);
        $plan = TrainingPlan::factory()->create(['client_id' => $client->id]);
        $mine = TrainingSession::factory()->create(['training_plan_id' => $plan->id, 'trainer_profile_id' => $profile->id, 'session_date' => BusinessDate::today()]);
        // Same client, another trainer: visible to the trainer elsewhere, but not on "my" dashboard.
        TrainingSession::factory()->at('12:00', '13:00')->create(['training_plan_id' => $plan->id, 'session_date' => BusinessDate::today()]);
        $otherClient = Client::factory()->create(['name' => 'Other Olga']);
        TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->create(['client_id' => $otherClient->id])->id, 'session_date' => BusinessDate::today()]);

        $this->actingAs($trainer)->get('/')->assertOk()
            ->assertSee("Today's schedule", false)
            ->assertSee('Assigned Ann')
            ->assertSee('09:00–10:00')
            ->assertDontSee('12:00–13:00')
            ->assertDontSee('Other Olga')
            ->assertDontSee('Other sessions')
            ->assertSee(route('workout-logs.create', ['client' => $client->id, 'session' => $mine->id]), false);
    }

    public function test_manager_sees_all_sessions_without_log_buttons_when_they_cannot_log(): void
    {
        $manager = $this->userWithPermissions('view clients', 'view training groups', 'view training sessions');
        $client = Client::factory()->create(['name' => 'Any Client']);
        $session = TrainingSession::factory()->create([
            'training_plan_id' => TrainingPlan::factory()->create(['client_id' => $client->id])->id,
            'session_date' => BusinessDate::today(),
        ]);
        TrainingSession::factory()->create(['session_date' => BusinessDate::today()->addDay()]);

        $this->actingAs($manager)->get('/')->assertOk()
            ->assertSee('Any Client')
            ->assertDontSee('Log workout')
            ->assertDontSee(route('workout-logs.create', ['client' => $client->id, 'session' => $session->id]), false);
    }

    public function test_recent_logs_are_limited_to_the_trainers_clients(): void
    {
        $trainer = $this->userWithPermissions('view assigned clients', 'view workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $trainer->id]);
        $client = Client::factory()->create();
        ClientTrainerAssignment::factory()->create(['client_id' => $client->id, 'trainer_profile_id' => $profile->id]);
        WorkoutLog::factory()->create(['client_id' => $client->id, 'name' => 'Mine leg day']);
        WorkoutLog::factory()->create(['name' => 'Someone else push day']);

        $this->actingAs($trainer)->get('/')->assertOk()
            ->assertSee('My clients &amp; recent logs', false)
            ->assertSee('Assigned clients')
            ->assertSee('Mine leg day')
            ->assertDontSee('Someone else push day');

        $this->actingAs($this->userWithPermissions('view clients', 'view workout logs'))->get('/')->assertOk()
            ->assertSee('Recent workout logs')
            ->assertSee('Mine leg day')->assertSee('Someone else push day')
            ->assertDontSee('Assigned clients');
    }

    public function test_menu_hides_links_without_permission_and_fixes_the_label(): void
    {
        $this->actingAs($this->userWithPermissions())->get('/')->assertOk()
            ->assertSee('Change Your Password')
            ->assertDontSee('Change You Password')
            ->assertDontSee('Client Management')
            ->assertDontSee('User Management');

        $this->actingAs($this->userWithPermissions('view assigned clients'))->get('/')->assertOk()
            ->assertSee('View Clients')
            ->assertDontSee('Add Client')
            ->assertDontSee('User Management');

        $this->actingAs($this->userWithPermissions('manage roles'))->get('/')->assertOk()
            ->assertSee('User Management')->assertSee('Roles');
    }
}
