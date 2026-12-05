<?php

namespace Tests\Feature\WorkoutLogs;

use App\Enums\ClientStatus;
use App\Livewire\WorkoutLog\Editor;
use App\Livewire\WorkoutLog\Show;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Logging a workout (C54–C56, R43, R44). */
class WorkoutLogEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Client $client;
    private TrainingPlan $plan;
    private TrainingPlanWorkout $workout;
    private Exercise $squat;
    private Exercise $run;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->userWithPermissions('view clients', 'view workout logs', 'manage workout logs');
        $this->client = Client::factory()->create();
        $this->plan = TrainingPlan::factory()->create(['client_id' => $this->client->id]);
        $this->workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $this->plan->id, 'name' => 'Day A']);
        $this->squat = Exercise::factory()->create(['name' => 'Back squat']);
        $this->run = Exercise::factory()->create(['name' => 'Treadmill', 'tracks_reps' => false, 'tracks_weight' => false, 'tracks_distance' => true, 'tracks_duration' => true]);

        $this->planExercise($this->squat, 1, [[10, '95.00'], [8, '105.00']]);
    }

    private function planExercise(Exercise $exercise, int $position, array $sets): TrainingPlanExercise
    {
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $this->workout->id, 'exercise_id' => $exercise->id, 'position' => $position])->save();
        foreach ($sets as $n => [$reps, $weight]) {
            (new TrainingPlanExerciseSet())->forceFill([
                'training_plan_exercise_id' => $row->id, 'set_number' => $n + 1, 'target_reps' => $reps, 'target_weight' => $weight,
            ])->save();
        }

        return $row;
    }

    private function editor(array $query = [])
    {
        return Livewire::withQueryParams($query)->actingAs($this->user)->test(Editor::class, ['client' => $this->client]);
    }

    public function test_logs_a_plan_workout_with_changes_and_targets_kept(): void
    {
        $test = $this->editor(['workout' => $this->workout->id])
            ->assertSet('name', 'Day A')
            ->assertSet('entries.0.sets.0', ['reps' => '10', 'weight' => '95', 'duration_min' => '', 'duration_sec' => '', 'distance' => '', 'done' => false])
            ->set('entries.0.sets.1.reps', '6')
            ->call('addSet', 0)
            ->set('entries.0.sets.2.weight', '100')
            ->set('addExerciseId', (string) $this->run->id)
            ->call('addExercise')
            ->set('entries.1.sets.0.duration_min', '20')
            ->set('entries.1.sets.0.distance', '3000')
            ->set('entries.1.sets.0.reps', '99') // not tracked, cleared
            ->set('entries.1.notes', 'Easy pace')
            ->call('save')
            ->assertHasNoErrors();

        $log = WorkoutLog::sole();
        $test->assertRedirect(route('workout-logs.show', ['log' => $log->id]));
        $this->assertSame([$this->plan->id, $this->workout->id, null], [$log->training_plan_id, $log->training_plan_workout_id, $log->training_session_id]);
        $this->assertSame($this->user->id, (int) $log->created_by);

        [$squat, $run] = $log->exercises()->with('sets')->get();
        $this->assertSame(
            [[10, '95.00', 10, '95.00'], [6, '105.00', 8, '105.00'], [6, '100.00', null, null]],
            $squat->sets->map(fn ($s) => [$s->reps, $s->weight, $s->target_reps, $s->target_weight])->all()
        );
        $this->assertNotNull($squat->training_plan_exercise_id);
        $this->assertNull($run->training_plan_exercise_id);
        $this->assertSame([null, 1200, 3000], [$run->sets[0]->reps, $run->sets[0]->duration_seconds, $run->sets[0]->distance_m]);
        $this->assertSame('Easy pace', $run->notes);
    }

    public function test_remove_set_and_exercise_keep_targets_aligned(): void
    {
        $this->editor(['workout' => $this->workout->id])
            ->call('removeSet', 0, 0)
            ->assertSet('rows.0.targets.0.target_reps', 8)
            ->call('save')->assertHasNoErrors();

        $set = WorkoutLog::sole()->exercises()->sole()->sets()->sole();
        $this->assertSame([8, 8], [$set->reps, $set->target_reps]);

        $this->editor(['workout' => $this->workout->id])->call('removeExercise', 0)->call('save')->assertHasErrors('rows');
    }

    public function test_validation(): void
    {
        $test = $this->editor(['workout' => $this->workout->id])
            ->set('performedOn', BusinessDate::today()->addDay()->format('Y-m-d'))
            ->set('name', '')
            ->set('entries.0.sets.0.reps', '')
            ->set('entries.0.sets.0.weight', '')
            ->set('entries.0.sets.1.weight', '3000')
            ->call('save')
            ->assertHasErrors(['performedOn', 'name', 'entries.0.sets.0', 'entries.0.sets.1.weight']);
        $this->assertSame(0, WorkoutLog::count());

        $this->editor()->set('addExerciseId', (string) Exercise::factory()->inactive()->create()->id)
            ->call('addExercise')->assertHasErrors('addExerciseId')->assertSet('rows', []);
    }

    public function test_locked_rows_and_other_clients_workouts(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->editor(['workout' => $this->workout->id])->set('rows.0.exercise_id', $this->run->id);
    }

    public function test_workout_and_session_of_another_client_are_not_found(): void
    {
        $otherPlan = TrainingPlan::factory()->create();
        $otherWorkout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $otherPlan->id]);
        $otherSession = TrainingSession::factory()->create(['training_plan_id' => $otherPlan->id, 'session_date' => BusinessDate::today()]);

        $this->actingAs($this->user)->get(route('workout-logs.create', ['client' => $this->client->id, 'workout' => $otherWorkout->id]))->assertNotFound();
        $this->actingAs($this->user)->get(route('workout-logs.create', ['client' => $this->client->id, 'session' => $otherSession->id]))->assertNotFound();
    }

    public function test_logging_a_session_completes_it_and_deleting_reopens_it(): void
    {
        $session = TrainingSession::factory()->create([
            'training_plan_id' => $this->plan->id, 'training_plan_workout_id' => $this->workout->id,
            'session_date' => BusinessDate::today()->subDay(),
        ]);

        $this->editor(['session' => $session->id])
            ->assertSet('performedOn', $session->session_date->format('Y-m-d'))
            ->set('performedOn', '2001-01-01') // ignored: the date comes from the session
            ->call('save')->assertHasNoErrors();

        $log = WorkoutLog::sole();
        $this->assertSame($session->id, $log->training_session_id);
        $this->assertSame($session->session_date->format('Y-m-d'), $log->performed_on->format('Y-m-d'));
        $this->assertTrue($session->fresh()->isCompleted());
        $this->assertFalse($session->fresh()->isChangeable());

        // Opening the session again goes to its log.
        $this->editor(['session' => $session->id])->assertRedirect(route('workout-logs.show', ['log' => $log->id]));

        Livewire::actingAs($this->user)->test(Show::class, ['log' => $log])->call('deleteLog')
            ->assertRedirect(route('clients.show', ['client' => $this->client->id]));
        $this->assertSoftDeleted($log);
        $this->assertSame($this->user->id, (int) WorkoutLog::withTrashed()->find($log->id)->deleted_by);
        $this->assertSame(TrainingSession::STATUS_SCHEDULED, $session->fresh()->status);
    }

    public function test_future_cancelled_and_group_sessions_cannot_be_logged(): void
    {
        $future = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => BusinessDate::today()->addDay()]);
        $cancelled = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => BusinessDate::today(), 'status' => TrainingSession::STATUS_CANCELLED]);

        foreach ([$future, $cancelled] as $session) {
            $this->actingAs($this->user)->get(route('workout-logs.create', ['client' => $this->client->id, 'session' => $session->id]))->assertNotFound();
        }
        $this->assertFalse(TrainingSession::factory()->create(['training_plan_id' => TrainingPlan::factory()->forGroup()->create()->id, 'session_date' => BusinessDate::today()])->isLoggable());
    }

    public function test_session_logged_twice_is_rejected(): void
    {
        $session = TrainingSession::factory()->create(['training_plan_id' => $this->plan->id, 'session_date' => BusinessDate::today()]);
        $first = $this->editor(['session' => $session->id]);
        $second = $this->editor(['session' => $session->id]);

        $first->set('addExerciseId', (string) $this->squat->id)->call('addExercise')->set('entries.0.sets.0.reps', '5')->call('save')->assertHasNoErrors();
        $second->set('addExerciseId', (string) $this->squat->id)->call('addExercise')->set('entries.0.sets.0.reps', '5')->call('save')->assertHasErrors('session');
        $this->assertSame(1, WorkoutLog::count());
    }

    public function test_edit_replaces_rows(): void
    {
        $this->editor(['workout' => $this->workout->id])->call('save');
        $log = WorkoutLog::sole();

        Livewire::actingAs($this->user)->test(Editor::class, ['log' => $log])
            ->assertSet('entries.0.sets.1.reps', '8')
            ->assertSet('rows.0.targets.1.target_reps', 8)
            ->set('entries.0.sets.1.reps', '7')
            ->set('name', 'Day A (short)')
            ->call('save')->assertHasNoErrors()
            ->assertRedirect(route('workout-logs.show', ['log' => $log->id]));

        $log->refresh();
        $this->assertSame('Day A (short)', $log->name);
        $this->assertSame([10, 7], $log->exercises()->sole()->sets->pluck('reps')->all());
        $this->assertSame(1, \App\Models\WorkoutLogExercise::count());
        $this->assertSame(2, \App\Models\WorkoutLogSet::count());
    }

    public function test_inactive_client_cannot_get_new_logs_but_old_ones_can_be_edited(): void
    {
        $this->editor()->call('save'); // nothing saved, needs exercises
        $log = WorkoutLog::factory()->create(['client_id' => $this->client->id]);
        $this->client->forceFill(['status' => ClientStatus::Inactive])->save();

        $this->actingAs($this->user)->get(route('workout-logs.create', ['client' => $this->client->id]))->assertForbidden();
        $this->actingAs($this->user)->get(route('workout-logs.edit', ['log' => $log->id]))->assertOk();
    }
}
