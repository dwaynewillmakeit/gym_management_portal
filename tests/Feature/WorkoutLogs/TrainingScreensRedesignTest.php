<?php

namespace Tests\Feature\WorkoutLogs;

use App\Livewire\Schedule\Week;
use App\Livewire\WorkoutLog\Editor;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\RoutineExerciseSet;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogSet;
use App\Support\BusinessDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Stitch redesign of the training screens (C93–C97, R60). */
class TrainingScreensRedesignTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Client $client;
    private Exercise $bench;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->userWithPermissions('view clients', 'view workout logs', 'manage workout logs', 'manage routines');
        $this->client = Client::factory()->create();
        $this->bench = Exercise::factory()->create(['name' => 'Bench press']);
    }

    private function editor()
    {
        return Livewire::actingAs($this->user)->test(Editor::class, ['client' => $this->client]);
    }

    private function planWorkout(?Client $client = null): TrainingPlanWorkout
    {
        $plan = TrainingPlan::factory()->create(['client_id' => ($client ?? $this->client)->id, 'name' => 'Strength Foundations']);
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $plan->id, 'name' => 'Day A']);
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $workout->id, 'exercise_id' => $this->bench->id, 'position' => 1])->save();
        foreach ([[8, '95.00'], [8, '95.00']] as $n => [$reps, $weight]) {
            (new TrainingPlanExerciseSet())->forceFill(['training_plan_exercise_id' => $row->id, 'set_number' => $n + 1, 'target_reps' => $reps, 'target_weight' => $weight])->save();
        }

        return $workout;
    }

    private function routine(?User $owner = null): Routine
    {
        $routine = Routine::factory()->create(['owner_id' => ($owner ?? $this->user)->id, 'name' => 'Push day']);
        $row = RoutineExercise::factory()->create(['routine_id' => $routine->id, 'exercise_id' => $this->bench->id]);
        foreach ([[1, 12, '65.00'], [2, 10, '75.00'], [3, 8, '85.00']] as [$n, $reps, $weight]) {
            (new RoutineExerciseSet())->forceFill(['routine_exercise_id' => $row->id, 'set_number' => $n, 'target_reps' => $reps, 'target_weight' => $weight])->save();
        }

        return $routine;
    }

    // ----- Templates (C94) -----

    public function test_template_list_offers_blank_plan_workouts_and_routines(): void
    {
        $workout = $this->planWorkout();
        $routine = $this->routine();
        Routine::factory()->create(['name' => 'Someone elses routine']); // private to its owner (R33)

        $templates = $this->editor()->viewData('templates');

        $this->assertSame('Blank workout (name it yourself)', $templates['Start fresh']['blank']);
        $this->assertSame('Day A', $templates['Plan: Strength Foundations']['workout:' . $workout->id]);
        $this->assertSame(['routine:' . $routine->id => 'Push day'], $templates['Routines']);
    }

    public function test_loading_a_routine_copies_its_targets_without_a_plan_link(): void
    {
        $routine = $this->routine();

        $this->editor()
            ->call('loadTemplate', 'routine:' . $routine->id)
            ->assertSet('name', 'Push day')
            ->assertSet('template', 'routine:' . $routine->id)
            ->assertSet('planId', null)
            ->assertSet('rows.0.plan_exercise_id', null)
            ->assertSet('rows.0.targets.2.target_reps', 8)
            ->assertSet('entries.0.sets.1', ['reps' => '10', 'weight' => '75', 'duration_min' => '', 'duration_sec' => '', 'distance' => '', 'done' => false])
            ->call('save')->assertHasNoErrors();

        $log = WorkoutLog::sole();
        $this->assertNull($log->training_plan_workout_id);
        $this->assertSame([12, 10, 8], WorkoutLogSet::orderBy('set_number')->pluck('target_reps')->all());
    }

    public function test_loading_a_plan_workout_then_blank_replaces_the_exercises(): void
    {
        $workout = $this->planWorkout();

        $editor = $this->editor()
            ->call('loadTemplate', 'workout:' . $workout->id)
            ->assertSet('workoutId', $workout->id)
            ->assertSet('name', 'Day A')
            ->assertCount('rows', 1);

        $editor->call('loadTemplate', 'blank')
            ->assertSet('rows', [])
            ->assertSet('workoutId', null)
            ->assertSet('planId', null)
            ->assertSet('name', '')
            ->call('save')->assertHasErrors(['name', 'rows']);
    }

    public function test_cannot_load_another_clients_workout_or_a_private_routine(): void
    {
        $otherWorkout = $this->planWorkout(Client::factory()->create());
        $privateRoutine = $this->routine(User::factory()->create());

        $this->editor()
            ->call('loadTemplate', 'workout:' . $otherWorkout->id)->assertHasErrors('template')->assertSet('rows', [])
            ->call('loadTemplate', 'routine:' . $privateRoutine->id)->assertHasErrors('template')->assertSet('rows', []);
    }

    public function test_no_template_picker_when_editing_or_logging_a_session(): void
    {
        $log = WorkoutLog::factory()->create(['client_id' => $this->client->id]);
        $edit = Livewire::actingAs($this->user)->test(Editor::class, ['log' => $log]);
        $this->assertSame([], $edit->viewData('templates'));
        $edit->call('loadTemplate', 'blank')->assertForbidden();

        $session = TrainingSession::factory()->create([
            'training_plan_id' => $this->planWorkout()->training_plan_id,
            'session_date' => BusinessDate::today(),
        ]);
        $fromSession = Livewire::withQueryParams(['session' => $session->id])->actingAs($this->user)
            ->test(Editor::class, ['client' => $this->client]);
        $this->assertSame([], $fromSession->viewData('templates'));
    }

    // ----- Done tick (C93, R60) -----

    public function test_done_tick_is_saved_shown_and_left_unrecorded_on_older_logs(): void
    {
        $workout = $this->planWorkout();

        $this->editor()
            ->call('loadTemplate', 'workout:' . $workout->id)
            ->set('entries.0.sets.0.done', true)
            ->call('save')->assertHasNoErrors();

        $log = WorkoutLog::sole();
        $this->assertSame([true, false], WorkoutLogSet::orderBy('set_number')->get()->pluck('is_completed')->all());

        $this->actingAs($this->user)->get(route('workout-logs.show', ['log' => $log->id]))
            ->assertOk()->assertSee('<th>Done</th>', false);

        // An older log (null) stays null when edited without touching the ticks.
        WorkoutLogSet::query()->update(['is_completed' => null]);
        Livewire::actingAs($this->user)->test(Editor::class, ['log' => $log])
            ->assertSet('entries.0.sets.0.done', null)
            ->set('notes', 'Edited')
            ->call('save')->assertHasNoErrors();
        $this->assertSame([null, null], WorkoutLogSet::orderBy('set_number')->get()->pluck('is_completed')->all());
        $this->actingAs($this->user)->get(route('workout-logs.show', ['log' => $log->id]))
            ->assertOk()->assertDontSee('<th>Done</th>', false);
    }

    public function test_added_sets_copy_values_but_not_the_tick(): void
    {
        $this->editor()
            ->set('addExerciseId', (string) $this->bench->id)->call('addExercise')
            ->set('entries.0.sets.0.reps', '5')
            ->set('entries.0.sets.0.done', true)
            ->call('addSet', 0)
            ->assertSet('entries.0.sets.1.reps', '5')
            ->assertSet('entries.0.sets.1.done', false);
    }

    // ----- Schedule popup (C97) -----

    public function test_schedule_popup_links_follow_permissions(): void
    {
        $plan = TrainingPlan::factory()->create(['client_id' => $this->client->id, 'name' => 'Strength Foundations']);
        $session = TrainingSession::factory()->create(['training_plan_id' => $plan->id, 'session_date' => BusinessDate::today()]);

        $logger = $this->userWithPermissions('view clients', 'view training sessions', 'view training plans', 'view workout logs', 'manage workout logs');
        $details = Livewire::actingAs($logger)->test(Week::class)->viewData('details')[$session->id];
        $this->assertSame('1-on-1', $details['type']);
        $this->assertSame($this->client->name, $details['title']);
        $this->assertSame(route('training-plans.show', ['plan' => $plan->id]), $details['planUrl']);
        $this->assertSame(route('clients.show', ['client' => $this->client->id]), $details['targetUrl']);
        $this->assertSame(route('workout-logs.create', ['client' => $this->client->id, 'session' => $session->id]), $details['logUrl']);

        $viewer = $this->userWithPermissions('view clients', 'view training sessions');
        $details = Livewire::actingAs($viewer)->test(Week::class)->viewData('details')[$session->id];
        $this->assertNull($details['planUrl']);
        $this->assertNull($details['logUrl']);
        $this->assertNotNull($details['targetUrl']);
    }

    public function test_phone_day_strip_defaults_to_today_in_the_current_week(): void
    {
        $user = $this->userWithPermissions('view clients', 'view training sessions');

        $week = Livewire::actingAs($user)->test(Week::class);
        $this->assertSame(BusinessDate::today()->format('Y-m-d'), $week->viewData('defaultDay'));

        $week->call('nextWeek');
        $monday = BusinessDate::today()->startOfWeek()->addWeek()->format('Y-m-d');
        $this->assertSame($monday, $week->viewData('defaultDay'));
    }
}
