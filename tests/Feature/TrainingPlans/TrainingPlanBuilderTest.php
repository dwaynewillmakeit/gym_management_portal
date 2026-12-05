<?php

namespace Tests\Feature\TrainingPlans;

use App\Enums\ClientStatus;
use App\Livewire\Routine\Show as RoutineShow;
use App\Livewire\TrainingPlan\Plans;
use App\Livewire\TrainingPlan\Show;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\RoutineExerciseSet;
use App\Models\TrainingGroup;
use App\Models\TrainingPlan;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** Plans, workouts copied from routines and their exercises (C46–C48, R37–R38). */
class TrainingPlanBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->userWithPermissions(
            'view clients', 'view training groups', 'view training plans', 'manage training plans', 'manage routines'
        );
    }

    private function routineWithBench(string $name = 'Push day'): Routine
    {
        $routine = Routine::factory()->create(['owner_id' => $this->user->id, 'name' => $name]);
        $row = RoutineExercise::factory()->create([
            'routine_id' => $routine->id,
            'exercise_id' => Exercise::factory()->create(['name' => 'Bench press'])->id,
            'rest_seconds' => 90,
            'notes' => 'Pause',
        ]);
        foreach ([[1, 12, '95.00'], [2, 10, '105.00']] as [$n, $reps, $weight]) {
            $set = new RoutineExerciseSet();
            $set->forceFill(['routine_exercise_id' => $row->id, 'set_number' => $n, 'target_reps' => $reps, 'target_weight' => $weight])->save();
        }

        return $routine;
    }

    private function show(TrainingPlan $plan)
    {
        return Livewire::actingAs($this->user)->test(Show::class, ['plan' => $plan]);
    }

    public function test_creates_client_and_group_plans_with_valid_dates(): void
    {
        $client = Client::factory()->create();

        Livewire::actingAs($this->user)->test(Plans::class, ['client' => $client])
            ->call('openAddModal')
            ->assertSet('form.starts_on', BusinessDate::today()->format('Y-m-d'))
            ->set('form.name', 'Strength block')
            ->set('form.starts_on', '2027-01-10')
            ->set('form.ends_on', '2027-01-01')
            ->call('save')
            ->assertHasErrors(['form.ends_on'])
            ->set('form.ends_on', '2027-03-01')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect();

        $plan = TrainingPlan::sole();
        $this->assertSame($client->id, $plan->client_id);
        $this->assertNull($plan->training_group_id);
        $this->assertSame('2027-01-10', $plan->starts_on->format('Y-m-d'));
        $this->assertSame($this->user->id, (int) $plan->created_by);

        $group = TrainingGroup::factory()->create();
        Livewire::actingAs($this->user)->test(Plans::class, ['group' => $group])
            ->call('openAddModal')
            ->set('form.name', 'Group block')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertTrue(TrainingPlan::where('training_group_id', $group->id)->whereNull('client_id')->exists());
    }

    public function test_inactive_client_or_group_cannot_get_a_new_plan(): void
    {
        $client = Client::factory()->create();
        $client->forceFill(['status' => ClientStatus::Inactive])->save();
        $group = TrainingGroup::factory()->inactive()->create();

        Livewire::actingAs($this->user)->test(Plans::class, ['client' => $client])
            ->assertDontSee('New Plan')
            ->set('form.name', 'Nope')->set('form.starts_on', '2027-01-01')
            ->call('save')->assertHasErrors('form.name');
        Livewire::actingAs($this->user)->test(Plans::class, ['group' => $group])
            ->set('form.name', 'Nope')->set('form.starts_on', '2027-01-01')
            ->call('save')->assertHasErrors('form.name');

        $this->assertSame(0, TrainingPlan::count());
    }

    public function test_status_from_dates(): void
    {
        $today = BusinessDate::today();
        $plan = TrainingPlan::factory()->make(['starts_on' => $today->addDay()]);
        $this->assertSame(TrainingPlan::STATUS_UPCOMING, $plan->status($today));

        $plan->starts_on = $today;
        $this->assertSame(TrainingPlan::STATUS_CURRENT, $plan->status($today));

        $plan->starts_on = $today->subMonth();
        $plan->ends_on = $today->subDay();
        $this->assertSame(TrainingPlan::STATUS_FINISHED, $plan->status($today));
    }

    public function test_workout_from_routine_is_a_snapshot(): void
    {
        $routine = $this->routineWithBench();
        $plan = TrainingPlan::factory()->create();

        $this->show($plan)
            ->call('openWorkoutModal')
            ->set('workoutRoutineId', (string) $routine->id)
            ->assertSet('workoutName', 'Push day')
            ->call('saveWorkout')
            ->assertHasNoErrors();

        $workout = $plan->workouts()->with('exercises.sets', 'exercises.exercise')->sole();
        $this->assertSame($routine->id, $workout->source_routine_id);
        $copy = $workout->exercises->sole();
        $this->assertSame(90, $copy->rest_seconds);
        $this->assertSame('Pause', $copy->notes);
        $this->assertSame('2 sets: 12 / 10 reps · 95 / 105 lb', $copy->targetSummary());

        // Editing the routine afterwards doesn't change the plan…
        $routineRow = $routine->exercises()->sole();
        Livewire::actingAs($this->user)->test(RoutineShow::class, ['routine' => $routine])
            ->call('openExerciseModal', $routineRow->id)
            ->set('form.sets', [['reps' => '5', 'weight' => '200', 'duration_min' => '', 'duration_sec' => '', 'distance' => '']])
            ->call('saveExercise')->assertHasNoErrors();
        $this->assertSame('2 sets: 12 / 10 reps · 95 / 105 lb', $copy->fresh()->load('sets', 'exercise')->targetSummary());

        // …and editing the plan doesn't change the routine.
        $this->show($plan)
            ->call('openExerciseModal', $workout->id, $copy->id)
            ->set('form.sets', [['reps' => '20', 'weight' => '', 'duration_min' => '', 'duration_sec' => '', 'distance' => '']])
            ->call('saveExercise')->assertHasNoErrors();
        $this->assertSame([20], $copy->fresh()->sets->pluck('target_reps')->all());
        $this->assertSame([5], $routineRow->fresh()->sets->pluck('target_reps')->all());
    }

    public function test_only_own_active_routines_can_be_copied(): void
    {
        $plan = TrainingPlan::factory()->create();
        $someoneElses = Routine::factory()->create();
        $inactive = Routine::factory()->inactive()->create(['owner_id' => $this->user->id]);

        foreach ([$someoneElses, $inactive] as $routine) {
            $this->show($plan)
                ->call('openWorkoutModal')
                ->set('workoutName', 'Copy')
                ->set('workoutRoutineId', (string) $routine->id)
                ->call('saveWorkout')
                ->assertHasErrors('workoutRoutineId');
        }

        $this->show($plan)->call('openWorkoutModal')->call('saveWorkout')->assertHasErrors(['workoutName' => 'required']);

        $this->show($plan)->call('openWorkoutModal')->set('workoutName', 'Mobility')->call('saveWorkout')->assertHasNoErrors();
        $this->assertSame(['Mobility'], $plan->workouts()->pluck('name')->all());
        $this->assertSame(0, $plan->workouts()->sole()->exercises()->count());
    }

    public function test_rename_move_remove_workouts_and_limit(): void
    {
        $plan = TrainingPlan::factory()->create();
        foreach (['A', 'B', 'C'] as $name) {
            $this->show($plan)->call('openWorkoutModal')->set('workoutName', $name)->call('saveWorkout');
        }
        [$a, $b, $c] = $plan->workouts()->get()->all();

        $this->show($plan)->call('openWorkoutModal', $b->id)->assertSet('workoutName', 'B')
            ->set('workoutName', 'Day B')->call('saveWorkout')->assertHasNoErrors();
        $this->assertSame('Day B', $b->fresh()->name);
        $this->assertSame(3, $plan->workouts()->count());

        $this->show($plan)->call('moveWorkout', $c->id, -1);
        $this->assertSame([$a->id, $c->id, $b->id], $plan->workouts()->pluck('id')->all());

        $this->show($plan)->call('removeWorkout', $a->id);
        $this->assertSoftDeleted($a);
        $this->assertSame([1, 2], $plan->workouts()->pluck('position')->all());

        for ($i = $plan->workouts()->count(); $i < TrainingPlan::MAX_WORKOUTS; $i++) {
            $this->show($plan)->call('openWorkoutModal')->set('workoutName', "W$i")->call('saveWorkout');
        }
        $this->show($plan)->call('openWorkoutModal')->set('workoutName', 'One too many')->call('saveWorkout')
            ->assertHasErrors('workoutName');
        $this->assertSame(TrainingPlan::MAX_WORKOUTS, $plan->workouts()->count());
    }

    public function test_workout_exercises_add_move_remove(): void
    {
        $plan = TrainingPlan::factory()->create();
        $this->show($plan)->call('openWorkoutModal')->set('workoutName', 'Day A')->call('saveWorkout');
        $workout = $plan->workouts()->sole();
        $squat = Exercise::factory()->create();
        $row = [['reps' => '8', 'weight' => '135', 'duration_min' => '', 'duration_sec' => '', 'distance' => '']];

        foreach ([$squat, $squat] as $exercise) {
            $this->show($plan)->call('openExerciseModal', $workout->id)
                ->set('form.exercise_id', (string) $exercise->id)->set('form.sets', $row)
                ->call('saveExercise')->assertHasNoErrors();
        }
        [$first, $second] = $workout->exercises()->get()->all();

        $this->show($plan)->call('openExerciseModal', $workout->id)
            ->set('form.exercise_id', (string) $squat->id)
            ->set('form.sets', [['reps' => '0', 'weight' => '', 'duration_min' => '', 'duration_sec' => '', 'distance' => '']])
            ->call('saveExercise')->assertHasErrors('form.sets.0.reps');

        $this->show($plan)->call('moveExercise', $workout->id, $second->id, -1);
        $this->assertSame([$second->id, $first->id], $workout->exercises()->pluck('id')->all());

        $this->show($plan)->call('removeExercise', $workout->id, $second->id);
        $this->assertSoftDeleted($second);
        $this->assertSame([1], $workout->exercises()->pluck('position')->all());
    }

    public function test_workouts_and_exercises_of_another_plan_are_unreachable(): void
    {
        $plan = TrainingPlan::factory()->create();
        $other = TrainingPlan::factory()->create();
        $this->show($other)->call('openWorkoutModal')->set('workoutName', 'Theirs')->call('saveWorkout');
        $theirs = $other->workouts()->sole();

        $this->assertThrows(fn () => $this->show($plan)->call('openWorkoutModal', $theirs->id), ModelNotFoundException::class);
        $this->assertThrows(fn () => $this->show($plan)->call('openExerciseModal', $theirs->id), ModelNotFoundException::class);
        $this->assertThrows(fn () => $this->show($plan)->call('removeWorkout', $theirs->id), ModelNotFoundException::class);
        $this->assertNotSoftDeleted($theirs);
    }

    public function test_edit_details_and_delete(): void
    {
        $plan = TrainingPlan::factory()->create(['name' => 'Old name']);

        $this->show($plan)->call('openDetailsModal')
            ->assertSet('details.name', 'Old name')
            ->set('details.name', 'New name')
            ->set('details.ends_on', BusinessDate::today()->addMonth()->format('Y-m-d'))
            ->call('saveDetails')->assertHasNoErrors();
        $this->assertSame('New name', $plan->fresh()->name);
        $this->assertNotNull($plan->fresh()->ends_on);

        $this->show($plan)->call('deletePlan')->assertRedirect(route('clients.show', ['client' => $plan->client_id]));
        $this->assertSoftDeleted($plan);
        $this->assertSame($this->user->id, (int) TrainingPlan::withTrashed()->find($plan->id)->deleted_by);
        $this->actingAs($this->user)->get("/training-plans/{$plan->id}")->assertNotFound();
    }

    public function test_ids_are_locked(): void
    {
        $plan = TrainingPlan::factory()->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->show($plan)->set('workoutId', 1);
    }
}
