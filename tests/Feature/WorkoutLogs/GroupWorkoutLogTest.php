<?php

namespace Tests\Feature\WorkoutLogs;

use App\Actions\WorkoutLogs\SaveWorkoutLog;
use App\Enums\ClientStatus;
use App\Livewire\TrainingPlan\Show as PlanShow;
use App\Livewire\TrainingSession\PlanSessions;
use App\Livewire\WorkoutLog\ClientLogs;
use App\Livewire\WorkoutLog\GroupEditor;
use App\Livewire\WorkoutLog\Show;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** Group workout logging (C58–C60, R45, R46). */
class GroupWorkoutLogTest extends TestCase
{
    use RefreshDatabase;

    private User $trainer;
    private TrainingGroup $group;
    private TrainingPlan $plan;
    private TrainingPlanWorkout $workout;
    private TrainingSession $session;
    private Client $ann;
    private Client $ben;
    private Client $cat;
    private Exercise $squat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trainer = $this->userWithPermissions('view assigned clients', 'view training sessions', 'view workout logs', 'manage workout logs');
        $profile = TrainerProfile::factory()->create(['user_id' => $this->trainer->id]);

        $this->group = TrainingGroup::factory()->create(['name' => 'Bootcamp']);
        TrainingGroupTrainer::factory()->create(['training_group_id' => $this->group->id, 'trainer_profile_id' => $profile->id]);
        [$this->ann, $this->ben, $this->cat] = collect(['Ann Ames', 'Ben Bell', 'Cat Cole'])->map(function ($name) {
            $client = Client::factory()->create(['name' => $name]);
            TrainingGroupMember::factory()->create(['training_group_id' => $this->group->id, 'client_id' => $client->id]);

            return $client;
        })->all();

        $this->plan = TrainingPlan::factory()->forGroup($this->group)->create();
        $this->workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $this->plan->id, 'name' => 'Circuit']);
        $this->squat = Exercise::factory()->create(['name' => 'Goblet squat']);
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $this->workout->id, 'exercise_id' => $this->squat->id, 'position' => 1])->save();
        foreach ([[12, '20.00'], [10, '25.00']] as $n => [$reps, $weight]) {
            (new TrainingPlanExerciseSet())->forceFill([
                'training_plan_exercise_id' => $row->id, 'set_number' => $n + 1, 'target_reps' => $reps, 'target_weight' => $weight,
            ])->save();
        }

        $this->session = TrainingSession::factory()->create([
            'training_plan_id' => $this->plan->id,
            'training_plan_workout_id' => $this->workout->id,
            'trainer_profile_id' => $profile->id,
            'session_date' => BusinessDate::today(),
        ]);
    }

    private function editor(array $query, ?User $user = null)
    {
        return Livewire::withQueryParams($query)->actingAs($user ?? $this->trainer)->test(GroupEditor::class, ['group' => $this->group]);
    }

    public function test_logs_the_members_present_and_completes_the_session(): void
    {
        [$a, $b, $c] = [$this->ann->id, $this->ben->id, $this->cat->id];

        $this->editor(['session' => $this->session->id])
            ->assertSet('memberIds', [$a, $b, $c])
            ->assertSet('name', 'Circuit')
            ->assertSet('activeMemberId', $a)
            ->assertSet("entries.$a.0.sets.0", ['reps' => '12', 'weight' => '20', 'duration_min' => '', 'duration_sec' => '', 'distance' => ''])
            ->set("present.$b", false) // absent: no log
            ->set("entries.$a.0.sets.1.reps", '8')
            ->set("memberNotes.$a", 'Strong today')
            ->call('selectMember', $c)
            ->call('addSet', $c, 0)
            ->set("entries.$c.0.sets.2.weight", '30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('training-plans.show', ['plan' => $this->plan->id]));

        $this->assertSame(TrainingSession::STATUS_COMPLETED, $this->session->fresh()->status);
        $logs = WorkoutLog::orderBy('client_id')->get();
        $this->assertSame([$a, $c], $logs->pluck('client_id')->map(fn ($id) => (int) $id)->all());
        foreach ($logs as $log) {
            $this->assertSame([$this->session->id, $this->plan->id, $this->workout->id, 'Circuit'],
                [(int) $log->training_session_id, (int) $log->training_plan_id, (int) $log->training_plan_workout_id, $log->name]);
            $this->assertSame(BusinessDate::today()->format('Y-m-d'), $log->performed_on->format('Y-m-d'));
        }
        $this->assertSame('Strong today', $logs[0]->notes);
        $this->assertNull($logs[1]->notes);

        $annSets = $logs[0]->exercises()->sole()->sets;
        $this->assertSame([[12, 12], [8, 10]], $annSets->map(fn ($s) => [$s->reps, $s->target_reps])->all());
        $catSets = $logs[1]->exercises()->sole()->sets;
        $this->assertSame([['20.00', '20.00'], ['25.00', '25.00'], ['30.00', null]], $catSets->map(fn ($s) => [$s->weight, $s->target_weight])->all());
    }

    public function test_group_logs_are_marked_and_link_back_to_the_group(): void
    {
        $groupUrl = route('training-groups.show', ['group' => $this->group->id]);
        $badgeLink = '<a href="' . $groupUrl . '" class="badge bg-label-info ms-1"';
        $badgeText = '<span class="badge bg-label-info ms-1" title="Group: Bootcamp">Group</span>';
        $log = WorkoutLog::factory()->create(['client_id' => $this->ann->id, 'name' => 'Circuit', 'training_plan_id' => $this->plan->id]);
        $own = TrainingPlan::factory()->create(['client_id' => $this->ben->id]);
        WorkoutLog::factory()->create(['client_id' => $this->ben->id, 'name' => 'Solo day', 'training_plan_id' => $own->id]);
        WorkoutLog::factory()->create(['client_id' => $this->ben->id, 'name' => 'Free day']);
        $admin = $this->adminUser();

        Livewire::actingAs($admin)->test(ClientLogs::class, ['client' => $this->ann])
            ->assertSee('Circuit')->assertSeeHtml($badgeLink);
        Livewire::actingAs($admin)->test(ClientLogs::class, ['client' => $this->ben])
            ->assertSee('Solo day')->assertSee('Free day')->assertDontSee('title="Group:', false);

        // Overview "Recent Workout Logs" plus the Workouts tab.
        $html = $this->actingAs($admin)->get(route('clients.show', ['client' => $this->ann->id]))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, $badgeLink));

        // The log page names the group and links to it.
        $this->actingAs($admin)->get(route('workout-logs.show', ['log' => $log->id]))->assertOk()
            ->assertSee('href="' . $groupUrl . '">Bootcamp</a>', false);

        // Staff who can't open training groups see the name without a link.
        $viewer = $this->userWithPermissions('view clients', 'view workout logs');
        Livewire::actingAs($viewer)->test(ClientLogs::class, ['client' => $this->ann])
            ->assertSeeHtml($badgeText)->assertDontSee($groupUrl, false);
        $this->actingAs($viewer)->get(route('workout-logs.show', ['log' => $log->id]))->assertOk()
            ->assertSee('Bootcamp')->assertDontSee($groupUrl, false);
    }

    public function test_copy_to_all_and_shared_exercises(): void
    {
        [$a, $b, $c] = [$this->ann->id, $this->ben->id, $this->cat->id];
        $plank = Exercise::factory()->create(['tracks_reps' => false, 'tracks_weight' => false, 'tracks_duration' => true]);

        $this->editor(['session' => $this->session->id])
            ->set("present.$c", false)
            ->call('removeSet', $a, 0, 0)
            ->set("entries.$a.0.sets.0.reps", '15')
            ->call('copyToAll', 0)
            ->assertSet("entries.$b.0.sets", [['reps' => '15', 'weight' => '25', 'duration_min' => '', 'duration_sec' => '', 'distance' => '']])
            ->assertSet("targets.$b.0.0.target_reps", 10)
            ->assertSet("entries.$c.0.sets.0.reps", '12') // absent members are left alone
            ->set('addExerciseId', (string) $plank->id)
            ->call('addExercise')
            ->assertCount("entries.$b", 2)
            ->set("entries.$a.1.sets.0.duration_min", '1')
            ->set("entries.$b.1.sets.0.duration_sec", '45')
            ->call('save')
            ->assertHasNoErrors();

        $ben = WorkoutLog::where('client_id', $b)->sole()->exercises()->with('sets')->get();
        $this->assertSame([15, 10], [$ben[0]->sets->sole()->reps, $ben[0]->sets->sole()->target_reps]);
        $this->assertSame(45, $ben[1]->sets->sole()->duration_seconds);
        $this->assertSame(0, WorkoutLog::where('client_id', $c)->count());
    }

    public function test_validation_per_member(): void
    {
        [$a, $b, $c] = [$this->ann->id, $this->ben->id, $this->cat->id];

        $this->editor(['session' => $this->session->id])
            ->set("entries.$b.0.sets.0.reps", '')
            ->set("entries.$b.0.sets.0.weight", '')
            ->set("entries.$c.0.sets.1.weight", '5000')
            ->set("memberNotes.$a", str_repeat('x', WorkoutLog::NOTES_MAX + 1))
            ->call('save')
            ->assertHasErrors(["entries.$b.0.sets.0", "entries.$c.0.sets.1.weight", "memberNotes.$a"])
            ->assertSet('activeMemberId', $a);

        $test = $this->editor(['session' => $this->session->id])
            ->set("present.$a", false)->set("present.$b", false)
            ->set("entries.$c.0.sets.0.reps", '')->set("entries.$c.0.sets.0.weight", '')
            ->call('save')
            ->assertHasErrors(["entries.$c.0.sets.0"])
            ->assertSet('activeMemberId', $c); // jumps to the member with the problem

        $test->set("present.$c", false)->call('save')->assertHasErrors('present');
        $this->editor(['session' => $this->session->id])->call('removeExercise', 0)->call('save')->assertHasErrors('rows');
        $this->assertSame(0, WorkoutLog::count());
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $this->session->fresh()->status);
    }

    public function test_reopen_completed_session_to_log_missed_members(): void
    {
        [$a, $b, $c] = [$this->ann->id, $this->ben->id, $this->cat->id];
        $this->editor(['session' => $this->session->id])->set("present.$c", false)->call('save')->assertHasNoErrors();

        $this->editor(['session' => $this->session->id])
            ->assertSet('memberIds', [$c])
            ->assertSee('Logged · view')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(3, WorkoutLog::where('training_session_id', $this->session->id)->count());

        $this->editor(['session' => $this->session->id])->assertSet('memberIds', [])->assertSee('already has a log');
    }

    public function test_member_logged_meanwhile_is_refused(): void
    {
        $page = $this->editor(['session' => $this->session->id])->set("present.{$this->ben->id}", false)->set("present.{$this->cat->id}", false);
        $this->editor(['session' => $this->session->id])->set("present.{$this->ben->id}", false)->set("present.{$this->cat->id}", false)->call('save');

        $page->call('save')->assertHasErrors('session');
        $this->assertSame(1, WorkoutLog::count());
    }

    public function test_logs_a_group_plan_workout_without_a_session(): void
    {
        $yesterday = BusinessDate::today()->subDay()->format('Y-m-d');

        $this->editor(['workout' => $this->workout->id])
            ->set('performedOn', BusinessDate::today()->addDay()->format('Y-m-d'))
            ->call('save')->assertHasErrors('performedOn')
            ->set('performedOn', $yesterday)
            ->call('save')->assertHasNoErrors();

        $this->assertSame(3, WorkoutLog::whereNull('training_session_id')->whereDate('performed_on', $yesterday)->count());
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $this->session->fresh()->status);
    }

    public function test_deleting_member_logs_reschedules_only_after_the_last(): void
    {
        $this->editor(['session' => $this->session->id])->set("present.{$this->cat->id}", false)->call('save');
        [$first, $second] = WorkoutLog::orderBy('id')->get();

        Livewire::actingAs($this->trainer)->test(Show::class, ['log' => $first])
            ->assertDontSee('The session will be scheduled again')
            ->call('deleteLog');
        $this->assertSame(TrainingSession::STATUS_COMPLETED, $this->session->fresh()->status);

        Livewire::actingAs($this->trainer)->test(Show::class, ['log' => $second])
            ->assertSee('The session will be scheduled again')
            ->call('deleteLog');
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $this->session->fresh()->status);

        // An individual session log still reschedules on delete.
        $client = Client::factory()->create();
        $session = TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->create(['client_id' => $client->id])->id, 'session_date' => BusinessDate::today(), 'status' => TrainingSession::STATUS_COMPLETED]);
        $log = WorkoutLog::factory()->create(['client_id' => $client->id, 'training_session_id' => $session->id]);
        app(SaveWorkoutLog::class)->delete($log);
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $session->fresh()->status);
    }

    public function test_ineligible_members_are_shown_but_not_loggable(): void
    {
        $this->cat->forceFill(['status' => ClientStatus::Inactive])->save();
        $former = Client::factory()->create(['name' => 'Dan Former']);
        TrainingGroupMember::factory()->left()->create(['training_group_id' => $this->group->id, 'client_id' => $former->id]);

        $this->editor(['session' => $this->session->id])
            ->assertSet('memberIds', [$this->ann->id, $this->ben->id])
            ->assertSee('Inactive client')
            ->assertDontSee('Dan Former')
            ->set("present.{$this->cat->id}", true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(0, WorkoutLog::where('client_id', $this->cat->id)->count());
    }

    public function test_structure_is_locked(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->editor(['session' => $this->session->id])->set('memberIds', [999]);
    }

    public function test_access(): void
    {
        $url = route('workout-logs.group-create', ['group' => $this->group->id, 'session' => $this->session->id]);
        $this->actingAs($this->trainer)->get($url)->assertOk()->assertSee('Log Group Workout');

        // Not leading the group, no manage permission, inactive group.
        $other = $this->userWithPermissions('view assigned clients', 'view workout logs', 'manage workout logs');
        $this->actingAs($other)->get($url)->assertForbidden();
        $viewer = $this->userWithPermissions('view training groups', 'view clients', 'view workout logs');
        $this->actingAs($viewer)->get($url)->assertForbidden();
        $this->group->forceFill(['is_active' => false])->save();
        $this->actingAs($this->trainer)->get($url)->assertForbidden();
        $this->group->forceFill(['is_active' => true])->save();

        // Sessions and workouts that can't be logged here.
        $otherGroupPlan = TrainingPlan::factory()->forGroup()->create();
        $foreign = TrainingSession::factory()->create(['training_plan_id' => $otherGroupPlan->id, 'session_date' => BusinessDate::today()]);
        $future = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => BusinessDate::today()->addDay()]);
        $cancelled = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => BusinessDate::today(), 'status' => TrainingSession::STATUS_CANCELLED]);
        $foreignWorkout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $otherGroupPlan->id]);
        foreach ([['session' => $foreign->id], ['session' => $future->id], ['session' => $cancelled->id], ['workout' => $foreignWorkout->id], []] as $query) {
            $this->actingAs($this->trainer)->get(route('workout-logs.group-create', ['group' => $this->group->id] + $query))->assertNotFound();
        }

        // Component actions re-check the group.
        $page = $this->editor(['session' => $this->session->id]);
        $this->group->forceFill(['is_active' => false])->save();
        $page->call('save')->assertForbidden();
    }

    public function test_plan_page_links(): void
    {
        $this->trainer->givePermissionTo('view training plans');

        Livewire::actingAs($this->trainer)->test(PlanSessions::class, ['plan' => $this->plan])
            ->assertSee('Log group workout');
        Livewire::actingAs($this->trainer)->test(PlanShow::class, ['plan' => $this->plan])
            ->assertSee(route('workout-logs.group-create', ['group' => $this->group->id, 'workout' => $this->workout->id]), false);

        $this->editor(['session' => $this->session->id])->set("present.{$this->cat->id}", false)->call('save');
        Livewire::actingAs($this->trainer)->test(PlanSessions::class, ['plan' => $this->plan])
            ->assertSee('Log missed members')
            ->assertSee('Logged:')
            ->assertSee('Ann Ames');
    }
}
