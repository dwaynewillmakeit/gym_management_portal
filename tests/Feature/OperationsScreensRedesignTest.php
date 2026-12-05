<?php

namespace Tests\Feature;

use App\Enums\FinanceType;
use App\Livewire\Dashboard;
use App\Livewire\TrainingGroup\All as GroupList;
use App\Livewire\TrainingGroup\Show as GroupShow;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\FinanceCategory;
use App\Models\FinanceTransaction;
use App\Models\Membership;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Support\BusinessDate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Memberships Overview, Expenses, Training Groups and trainer dashboard redesign (Stitch part 4, C100, R62). */
class OperationsScreensRedesignTest extends TestCase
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

    public function test_trainer_dashboard_lists_own_clients_with_log_buttons(): void
    {
        $trainer = $this->userWithPermissions('view assigned clients', 'view workout logs', 'manage workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $trainer->id]);
        foreach (['Ava One', 'Bea Two', 'Cai Three', 'Dee Four', 'Eve Five', 'Fay Six', 'Gus Seven'] as $name) {
            ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $profile->id, 'client_id' => Client::factory()->create(['name' => $name])->id]);
        }
        Client::factory()->create(['name' => 'Not Mine']);
        $ava = Client::where('name', 'Ava One')->first();

        $this->actingAs($trainer)->get('/')->assertOk()
            ->assertSee('My assigned clients')
            ->assertSee('Ava One')->assertSee('Fay Six')->assertDontSee('Gus Seven')->assertDontSee('Not Mine')
            ->assertSee('Showing 6 of 7.')
            ->assertSee(route('workout-logs.create', ['client' => $ava->id]), false);

        // Without logging rights the list stays, the Log buttons go.
        $viewer = $this->userWithPermissions('view assigned clients');
        $viewerProfile = TrainerProfile::factory()->create(['user_id' => $viewer->id]);
        ClientTrainerAssignment::factory()->create(['trainer_profile_id' => $viewerProfile->id, 'client_id' => $ava->id]);
        $this->actingAs($viewer)->get('/')->assertOk()
            ->assertSee('Ava One')
            ->assertDontSee(route('workout-logs.create', ['client' => $ava->id]), false);

        // Staff without a trainer profile get no such card.
        Livewire::actingAs($this->userWithPermissions('view clients', 'view workout logs'))->test(Dashboard::class)
            ->assertViewHas('cards', fn ($cards) => $cards['clients']['assigned'] === null)
            ->assertDontSee('My assigned clients');
    }

    public function test_expenses_page_has_section_pills_and_permission_aware_actions(): void
    {
        $category = FinanceCategory::factory()->create(['type' => FinanceType::Expense, 'name' => 'Premises']);
        FinanceTransaction::factory()->create([
            'type' => FinanceType::Expense, 'finance_category_id' => $category->id,
            'occurred_on' => '2026-12-01', 'description' => 'Monthly rent', 'party' => 'Plaza Ltd', 'amount' => '150000.00',
        ]);

        // Only one finance page: no pills, no edit / delete.
        $this->actingAs($this->userWithPermissions('view expenses'))->get('/finance/expenses')->assertOk()
            ->assertSee('Monthly rent')->assertSee('Plaza Ltd')->assertSee('$150,000.00')
            ->assertDontSee('Finance sections')
            ->assertDontSee('wire:click="delete(', false);

        $this->actingAs($this->adminUser())->get('/finance/expenses')->assertOk()
            ->assertSee('Finance sections')
            ->assertSeeInOrder(['Summary', 'Other Income', 'Expenses', 'Categories'])
            ->assertSee('active" href="' . route('finance.expenses') . '"', false)
            ->assertSee('wire:click="delete(', false);
    }

    public function test_membership_overview_offers_renew_only_with_permission(): void
    {
        $client = Client::factory()->create(['name' => 'Expiring Ed']);
        Membership::factory()->create([
            'client_id' => $client->id, 'plan_name' => 'Monthly',
            'start_date' => '2026-11-12', 'end_date' => '2026-12-11', 'warn_from_date' => '2026-12-04',
        ]);
        $renewUrl = route('memberships.renew', ['client' => $client->id]);

        $this->actingAs($this->userWithPermissions('view memberships'))->get('/memberships/overview')->assertOk()
            ->assertSee('Expiring Ed')->assertSee('Membership sections')
            ->assertDontSee($renewUrl, false)
            ->assertDontSee(route('memberships.plans'), false);

        $this->actingAs($this->userWithPermissions('view memberships', 'renew memberships', 'view membership plans'))
            ->get('/memberships/overview')->assertOk()
            ->assertSee($renewUrl, false)
            ->assertSee(route('memberships.plans'), false);
    }

    public function test_group_list_status_counts_and_log_button(): void
    {
        $active = TrainingGroup::factory()->create(['name' => 'Bootcamp', 'capacity' => 4]);
        TrainingGroup::factory()->create(['name' => 'Old Club', 'is_active' => false]);
        TrainingGroupMember::factory()->count(4)->create(['training_group_id' => $active->id]);
        // A group log starts from a session or plan workout: with a current plan the button opens the plan page.
        $plan = TrainingPlan::factory()->forGroup($active)->create(['starts_on' => BusinessDate::today()->subWeek()]);
        $logUrl = route('training-plans.show', ['plan' => $plan->id]);

        Livewire::actingAs($this->userWithPermissions('view training groups'))->test(GroupList::class)
            ->assertViewHas('statusCounts', ['active' => 1, 'inactive' => 1])
            ->assertSee('Bootcamp')->assertSee('4 / 4')->assertSee('Full')->assertDontSee('Old Club')
            ->assertDontSee($logUrl, false)
            ->set('statusFilter', 'inactive')
            ->assertSee('Old Club')->assertDontSee('Bootcamp');

        $logger = $this->userWithPermissions('view training groups', 'view workout logs', 'manage workout logs');
        Livewire::actingAs($logger)->test(GroupList::class)
            ->assertSee($logUrl, false)
            ->assertDontSee('href="' . route('workout-logs.group-create', ['group' => $active->id]) . '"', false);

        // A scheduled session today takes priority, and the link opens the group editor.
        $session = TrainingSession::factory()->create([
            'training_plan_id' => $plan->id,
            'session_date' => BusinessDate::today(),
        ]);
        $sessionUrl = route('workout-logs.group-create', ['group' => $active->id, 'session' => $session->id]);
        Livewire::actingAs($logger)->test(GroupList::class)->assertSee($sessionUrl, false);
        $this->actingAs($logger)->get($sessionUrl)->assertOk()->assertSee('Log Group Workout');

        // Trainers who only see the groups they lead get no status pills.
        $trainer = $this->userWithPermissions('view assigned clients');
        TrainingGroupTrainer::factory()->create([
            'training_group_id' => $active->id,
            'trainer_profile_id' => TrainerProfile::factory()->create(['user_id' => $trainer->id])->id,
        ]);
        Livewire::actingAs($trainer)->test(GroupList::class)
            ->assertViewHas('statusCounts', null)
            ->assertSee('Bootcamp');
    }

    public function test_group_page_shows_log_button_and_limits_long_member_lists(): void
    {
        $group = TrainingGroup::factory()->create(['name' => 'Big Group', 'capacity' => null]);
        $limit = GroupShow::MEMBER_PREVIEW;
        foreach (range(1, $limit + 1) as $i) {
            TrainingGroupMember::factory()->create([
                'training_group_id' => $group->id,
                'client_id' => Client::factory()->create(['name' => sprintf('Member %02d', $i)])->id,
            ]);
        }
        $last = sprintf('Member %02d', $limit + 1);

        Livewire::actingAs($this->userWithPermissions('view training groups'))->test(GroupShow::class, ['group' => $group])
            ->assertSee('Member 01')->assertDontSee($last)
            ->assertSee('Show all ' . ($limit + 1))
            ->assertDontSee('Log group workout')
            ->set('showAllMembers', true)
            ->assertSee($last)->assertDontSee('Show all');

        // No plan to log from: no button (it used to lead to a 404).
        $logger = $this->userWithPermissions('view training groups', 'view workout logs', 'manage workout logs');
        Livewire::actingAs($logger)->test(GroupShow::class, ['group' => $group])
            ->assertDontSee('Log group workout');

        $plan = TrainingPlan::factory()->forGroup($group)->create();
        Livewire::actingAs($logger)->test(GroupShow::class, ['group' => $group])
            ->assertSee('Log group workout')
            ->assertSee(route('training-plans.show', ['plan' => $plan->id]), false);
    }
}
