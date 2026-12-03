<?php

namespace Tests\Feature\TrainingSessions;

use App\Livewire\Schedule\Week;
use App\Livewire\TrainingSession\PlanSessions;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Session visibility follows the plan's client / group (R39). */
class SessionAccessTest extends TestCase
{
    use RefreshDatabase;

    private function monday(): CarbonImmutable
    {
        return BusinessDate::today()->startOfWeek(CarbonImmutable::MONDAY);
    }

    /** @return array{0: User, 1: array<string, TrainingSession>} */
    private function trainerWithSessions(): array
    {
        $user = $this->userWithPermissions('view assigned clients', 'view training sessions', 'manage training sessions');
        $profile = TrainerProfile::factory()->create(['user_id' => $user->id]);
        $date = $this->monday()->addDays(2);

        $mine = Client::factory()->create(['name' => 'Mine Mia']);
        ClientTrainerAssignment::factory()->create(['client_id' => $mine->id, 'trainer_profile_id' => $profile->id]);
        $led = TrainingGroup::factory()->create(['name' => 'Led Group']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $led->id, 'trainer_profile_id' => $profile->id]);

        $sessions = [
            'mine' => TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->create(['client_id' => $mine->id])->id, 'session_date' => $date]),
            'led' => TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->forGroup($led)->create()->id, 'session_date' => $date]),
            'other' => TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->create(['client_id' => Client::factory()->create(['name' => 'Other Otto'])->id])->id, 'session_date' => $date]),
            'otherGroup' => TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->forGroup(TrainingGroup::factory()->create(['name' => 'Other Group']))->create()->id, 'session_date' => $date]),
        ];

        return [$user, $sessions];
    }

    public function test_week_shows_only_visible_sessions_and_matches_policy(): void
    {
        [$user, $sessions] = $this->trainerWithSessions();

        $this->actingAs($user)->get('/schedule')->assertOk()
            ->assertSee('Mine Mia')->assertSee('Led Group')
            ->assertDontSee('Other Otto')->assertDontSee('Other Group');

        $visible = TrainingSession::visibleTo($user)->pluck('id')->sort()->values()->all();
        $byPolicy = TrainingSession::all()->filter(fn ($s) => $user->can('view', $s))->pluck('id')->sort()->values()->all();
        $this->assertSame($byPolicy, $visible);
        $this->assertSame([$sessions['mine']->id, $sessions['led']->id], $visible);

        Livewire::actingAs($user)->test(PlanSessions::class, ['plan' => $sessions['other']->plan])->assertForbidden();
    }

    public function test_staff_with_all_clients_and_groups_see_everything(): void
    {
        $this->trainerWithSessions();
        $manager = $this->userWithPermissions('view clients', 'view training groups', 'view training sessions');

        $this->assertSame(4, TrainingSession::visibleTo($manager)->count());
        // Clients only: group sessions stay hidden.
        $this->assertSame(2, TrainingSession::visibleTo($this->userWithPermissions('view clients', 'view training sessions'))->count());
    }

    public function test_permissions(): void
    {
        $session = TrainingSession::factory()->create();

        $this->actingAs($this->userWithPermissions('view clients'))->get('/schedule')->assertForbidden();
        $this->actingAs($this->userWithPermissions('view clients', 'view training plans'))
            ->get("/training-plans/{$session->training_plan_id}")->assertOk()->assertDontSee('Schedule Session');

        $viewer = $this->userWithPermissions('view clients', 'view training plans', 'view training sessions');
        $this->actingAs($viewer)->get("/training-plans/{$session->training_plan_id}")->assertOk()->assertSee('Sessions');
        Livewire::actingAs($viewer)->test(PlanSessions::class, ['plan' => $session->plan])->call('openScheduleModal')->assertForbidden();
        Livewire::actingAs($viewer)->test(PlanSessions::class, ['plan' => $session->plan])->call('startCancel', $session->id)->assertForbidden();
    }

    public function test_week_navigation_filters_and_deleted_plans(): void
    {
        $admin = $this->adminUser();
        $a = TrainerProfile::factory()->create();
        $b = TrainerProfile::factory()->create();
        $thisWeek = TrainingSession::factory()->create(['trainer_profile_id' => $a->id, 'session_date' => $this->monday(), 'notes' => null]);
        $nextWeek = TrainingSession::factory()->create(['trainer_profile_id' => $b->id, 'session_date' => $this->monday()->addWeek()]);
        $cancelled = TrainingSession::factory()->create(['session_date' => $this->monday()->addDay(), 'status' => TrainingSession::STATUS_CANCELLED]);

        $ids = fn ($test) => $test->viewData('sessions')->flatten()->pluck('id')->sort()->values()->all();

        $test = Livewire::actingAs($admin)->test(Week::class);
        $this->assertSame([$thisWeek->id], $ids($test));
        $test->set('showCancelled', true);
        $this->assertSame([$thisWeek->id, $cancelled->id], $ids($test));
        $test->call('nextWeek');
        $this->assertSame([$nextWeek->id], $ids($test));
        $test->set('trainerFilter', (string) $a->id);
        $this->assertSame([], $ids($test));
        $test->call('thisWeek');
        $this->assertSame([$thisWeek->id], $ids($test));

        $thisWeek->plan->delete();
        $this->assertSame([], $ids(Livewire::actingAs($admin)->test(Week::class)));
    }

    public function test_menu_and_trainer_role(): void
    {
        $this->actingAs($this->userWithPermissions('view training sessions'))->get('/schedule')->assertOk()->assertSee('/schedule');

        $this->seed(PermissionSeeder::class);
        $role = Role::findByName(TrainerProfile::ROLE);
        $this->assertTrue($role->hasPermissionTo('view training sessions'));
        $this->assertTrue($role->hasPermissionTo('manage training sessions'));
    }
}
