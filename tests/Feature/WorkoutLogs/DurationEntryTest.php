<?php

namespace Tests\Feature\WorkoutLogs;

use App\Livewire\WorkoutLog\Editor;
use App\Models\Client;
use App\Models\Exercise;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use App\Models\WorkoutLogSet;
use App\Support\Duration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Set durations are entered in minutes and seconds boxes (C107). */
class DurationEntryTest extends TestCase
{
    use RefreshDatabase;

    public function test_minutes_and_seconds_convert_both_ways(): void
    {
        $this->assertSame(['min' => '1', 'sec' => '30'], Duration::toInputs(90));
        $this->assertSame(['min' => '0', 'sec' => '45'], Duration::toInputs(45));
        $this->assertSame(['min' => '', 'sec' => ''], Duration::toInputs(null));
        $this->assertSame(90, Duration::fromInputs('1', '30'));
        $this->assertSame(45, Duration::fromInputs('', '45'));
        $this->assertSame(1200, Duration::fromInputs('20', ''));
        $this->assertNull(Duration::fromInputs('', ' '));
    }

    public function test_log_editor_shows_boxes_prefilled_from_the_plan_and_saves_seconds(): void
    {
        $user = $this->userWithPermissions('view clients', 'view workout logs', 'manage workout logs');
        $client = Client::factory()->create();
        $plank = Exercise::factory()->create(['name' => 'Side plank hold','tracks_reps' => false, 'tracks_weight' => false, 'tracks_duration' => true]);
        $plan = TrainingPlan::factory()->create(['client_id' => $client->id]);
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $plan->id, 'name' => 'Core']);
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $workout->id, 'exercise_id' => $plank->id, 'position' => 1])->save();
        (new TrainingPlanExerciseSet())->forceFill(['training_plan_exercise_id' => $row->id, 'set_number' => 1, 'target_duration_seconds' => 90])->save();

        $editor = Livewire::actingAs($user)->test(Editor::class, ['client' => $client])
            ->call('loadTemplate', 'workout:' . $workout->id)
            ->assertSet('entries.0.sets.0.duration_min', '1')
            ->assertSet('entries.0.sets.0.duration_sec', '30')
            ->assertSeeHtml('wire:model="entries.0.sets.0.duration_min"')
            ->assertSeeHtml('wire:model="entries.0.sets.0.duration_sec"')
            ->assertSeeHtml('inputmode="numeric"');

        // 0:00 is refused; seconds over 59 are refused.
        $editor->set('entries.0.sets.0.duration_min', '0')->set('entries.0.sets.0.duration_sec', '0')
            ->call('save')->assertHasErrors(['entries.0.sets.0.duration_min']);
        $editor->set('entries.0.sets.0.duration_sec', '75')
            ->call('save')->assertHasErrors(['entries.0.sets.0.duration_sec']);

        $editor->set('entries.0.sets.0.duration_min', '2')->set('entries.0.sets.0.duration_sec', '5')
            ->call('save')->assertHasNoErrors();
        $set = WorkoutLogSet::sole();
        $this->assertSame(125, $set->duration_seconds);
        $this->assertSame(90, $set->target_duration_seconds);
    }
}
