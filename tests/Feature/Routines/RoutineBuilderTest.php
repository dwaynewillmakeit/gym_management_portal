<?php

namespace Tests\Feature\Routines;

use App\Livewire\Routine\Show;
use App\Models\Exercise;
use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\User;
use App\Support\Duration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/** Builder: per-set targets (C43), ordered list (C44), rules R34–R35. */
class RoutineBuilderTest extends TestCase
{
    use RefreshDatabase;

    private User $trainer;
    private Routine $routine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->trainer = $this->userWithPermissions('manage routines');
        $this->routine = Routine::factory()->create(['owner_id' => $this->trainer->id]);
    }

    private function builder()
    {
        return Livewire::actingAs($this->trainer)->test(Show::class, ['routine' => $this->routine]);
    }

    private function addExercise(Exercise $exercise, array $sets, array $extra = [])
    {
        $test = $this->builder()->call('openExerciseModal')->set('form.exercise_id', (string) $exercise->id);
        $test->set('form.sets', $sets);
        foreach ($extra as $key => $value) {
            $test->set("form.$key", $value);
        }

        return $test->call('saveExercise');
    }

    public function test_adds_exercise_with_per_set_targets(): void
    {
        $bench = Exercise::factory()->create(['name' => 'Bench press']); // reps + weight

        $this->addExercise($bench, [
            ['reps' => '12', 'weight' => '95', 'duration' => '', 'distance' => ''],
            ['reps' => '10', 'weight' => '105.5', 'duration' => '', 'distance' => ''],
            ['reps' => '8', 'weight' => '', 'duration' => '', 'distance' => ''],
        ], ['rest_seconds' => '90', 'notes' => ' Pause at the bottom '])
            ->assertHasNoErrors()
            ->assertRedirect(route('routines.show', ['routine' => $this->routine->id]));

        $row = $this->routine->exercises()->with('sets', 'exercise')->sole();
        $this->assertSame(1, $row->position);
        $this->assertSame(90, $row->rest_seconds);
        $this->assertSame('Pause at the bottom', $row->notes);
        $this->assertSame([12, 10, 8], $row->sets->pluck('target_reps')->all());
        $this->assertSame(['95.00', '105.50', null], $row->sets->pluck('target_weight')->all());
        $this->assertSame([1, 2, 3], $row->sets->pluck('set_number')->all());
        $this->assertSame('3 sets: 12 / 10 / 8 reps · 95 / 105.5 / – lb', $row->targetSummary());
    }

    public function test_untracked_measures_are_cleared_and_duration_formats_parse(): void
    {
        $plank = Exercise::factory()->create(['tracks_reps' => false, 'tracks_weight' => false, 'tracks_duration' => true]);

        $this->addExercise($plank, [
            ['reps' => '10', 'weight' => '50', 'duration' => '1:30', 'distance' => '400'],
            ['reps' => '', 'weight' => '', 'duration' => '45', 'distance' => ''],
        ])->assertHasNoErrors();

        $sets = $this->routine->exercises()->sole()->sets;
        $this->assertSame([90, 45], $sets->pluck('target_duration_seconds')->all());
        $this->assertSame([null, null], $sets->pluck('target_reps')->all());
        $this->assertSame([null, null], $sets->pluck('target_weight')->all());
        $this->assertSame([null, null], $sets->pluck('target_distance_m')->all());
    }

    public function test_validation(): void
    {
        $bench = Exercise::factory()->create();
        $inactive = Exercise::factory()->inactive()->create();
        $run = Exercise::factory()->create(['tracks_reps' => false, 'tracks_weight' => false, 'tracks_duration' => true, 'tracks_distance' => true]);

        $this->builder()->call('openExerciseModal')->call('saveExercise')
            ->assertHasErrors(['form.exercise_id' => 'required']);

        $this->addExercise($inactive, [['reps' => '5', 'weight' => '', 'duration' => '', 'distance' => '']])
            ->assertHasErrors(['form.exercise_id' => 'exists']);

        $this->addExercise($bench, [['reps' => '0', 'weight' => '2500', 'duration' => '', 'distance' => '']], ['rest_seconds' => '4000'])
            ->assertHasErrors(['form.sets.0.reps', 'form.sets.0.weight', 'form.rest_seconds']);

        $this->addExercise($run, [['reps' => '', 'weight' => '', 'duration' => '1:75', 'distance' => '0']])
            ->assertHasErrors(['form.sets.0.duration', 'form.sets.0.distance']);

        $this->addExercise($bench, [])->assertHasErrors(['form.sets']);

        $tooMany = array_fill(0, RoutineExercise::MAX_SETS + 1, ['reps' => '5', 'weight' => '', 'duration' => '', 'distance' => '']);
        $this->addExercise($bench, $tooMany)->assertHasErrors(['form.sets' => 'max']);

        $this->assertSame(0, $this->routine->exercises()->count());
    }

    public function test_add_set_copies_last_and_respects_limits(): void
    {
        $test = $this->builder()->call('openExerciseModal')
            ->set('form.sets.0.reps', '10')
            ->call('addSet')
            ->assertSet('form.sets.1.reps', '10')
            ->call('removeSet', 0)
            ->assertCount('form.sets', 1)
            ->call('removeSet', 0)
            ->assertCount('form.sets', 1);

        for ($i = 0; $i < RoutineExercise::MAX_SETS + 3; $i++) {
            $test->call('addSet');
        }
        $test->assertCount('form.sets', RoutineExercise::MAX_SETS);
    }

    public function test_edit_replaces_sets_and_keeps_an_exercise_deactivated_later(): void
    {
        $exercise = Exercise::factory()->create(['name' => 'Old favourite']);
        $this->addExercise($exercise, [
            ['reps' => '10', 'weight' => '', 'duration' => '', 'distance' => ''],
            ['reps' => '10', 'weight' => '', 'duration' => '', 'distance' => ''],
        ])->assertHasNoErrors();
        $row = $this->routine->exercises()->sole();
        $exercise->forceFill(['is_active' => false])->save();

        $this->builder()
            ->assertSee('Inactive exercise')
            ->call('openExerciseModal', $row->id)
            ->assertSet('form.exercise_id', (string) $exercise->id)
            ->assertSee('Old favourite (inactive)')
            ->set('form.sets', [['reps' => '15', 'weight' => '', 'duration' => '', 'distance' => '']])
            ->call('saveExercise')
            ->assertHasNoErrors();

        $this->assertSame([15], $row->fresh()->sets->pluck('target_reps')->all());
    }

    public function test_same_exercise_twice_move_and_remove_keep_positions(): void
    {
        $a = Exercise::factory()->create(['name' => 'Squat']);
        $b = Exercise::factory()->create(['name' => 'Lunge']);
        $set = [['reps' => '10', 'weight' => '', 'duration' => '', 'distance' => '']];
        $this->addExercise($a, $set);
        $this->addExercise($b, $set);
        $this->addExercise($a, $set);

        [$first, $second, $third] = $this->routine->exercises()->get()->all();
        $this->assertSame([1, 2, 3], [$first->position, $second->position, $third->position]);

        $this->builder()->call('moveExercise', $third->id, -1);
        $this->assertSame([$first->id, $third->id, $second->id], $this->routine->exercises()->pluck('id')->all());

        // Moving the first row up does nothing.
        $this->builder()->call('moveExercise', $first->id, -1);
        $this->assertSame([$first->id, $third->id, $second->id], $this->routine->exercises()->pluck('id')->all());

        $this->builder()->call('removeExercise', $first->id);
        $this->assertSoftDeleted($first);
        $this->assertSame($this->trainer->id, (int) RoutineExercise::withTrashed()->find($first->id)->deleted_by);
        $this->assertSame([1, 2], $this->routine->exercises()->pluck('position')->all());
        $this->assertSame([$third->id, $second->id], $this->routine->exercises()->pluck('id')->all());
    }

    public function test_inactive_routine_is_read_only(): void
    {
        $exercise = Exercise::factory()->create();
        $row = RoutineExercise::factory()->create(['routine_id' => $this->routine->id, 'exercise_id' => $exercise->id]);

        $this->builder()->call('setActive', false);
        $this->assertFalse($this->routine->fresh()->is_active);
        $this->routine->refresh();

        $this->builder()
            ->assertDontSee('Add Exercise')
            ->assertSee('This routine is inactive')
            ->call('removeExercise', $row->id)
            ->assertHasErrors('routine');
        $this->assertNotSoftDeleted($row);

        $this->addExercise($exercise, [['reps' => '5', 'weight' => '', 'duration' => '', 'distance' => '']])
            ->assertHasErrors('routine');
        $this->assertSame(1, $this->routine->exercises()->count());

        $this->builder()->call('setActive', true);
        $this->assertTrue($this->routine->fresh()->is_active);
    }

    public function test_edit_details(): void
    {
        Routine::factory()->create(['owner_id' => $this->trainer->id, 'name' => 'Taken']);

        $this->builder()->call('openDetailsModal')
            ->assertSet('details.name', $this->routine->name)
            ->set('details.name', 'Taken')
            ->call('saveDetails')
            ->assertHasErrors(['details.name' => 'unique'])
            ->set('details.name', 'Upper body')
            ->set('details.description', 'Twice a week')
            ->call('saveDetails')
            ->assertHasNoErrors();

        $this->assertSame('Upper body', $this->routine->fresh()->name);
        $this->assertSame('Twice a week', $this->routine->fresh()->description);
    }

    public function test_routine_exercise_id_is_locked(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        $this->builder()->set('routineExerciseId', 5);
    }

    public function test_duration_helper(): void
    {
        $this->assertSame(90, Duration::parse('90'));
        $this->assertSame(90, Duration::parse('1:30'));
        $this->assertSame(3723, Duration::parse('1:02:03'));
        $this->assertNull(Duration::parse('1:75'));
        $this->assertNull(Duration::parse('abc'));
        $this->assertNull(Duration::parse(''));
        $this->assertSame('45s', Duration::format(45));
        $this->assertSame('1:30', Duration::format(90));
        $this->assertSame('1:02:03', Duration::format(3723));
        $this->assertSame('1:30', Duration::forInput(90));
    }
}
