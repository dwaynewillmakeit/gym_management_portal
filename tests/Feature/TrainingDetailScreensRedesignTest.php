<?php

namespace Tests\Feature;

use App\Enums\ExerciseListType;
use App\Livewire\WorkoutLog\Editor;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\Exercise;
use App\Models\ExerciseListItem;
use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\RoutineExerciseSet;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use App\Models\WorkoutLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Workout log, trainer, exercise, routine and group progress detail screens (Stitch part 8, C105, R66). */
class TrainingDetailScreensRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_workout_log_page_has_back_link_and_phone_set_lines(): void
    {
        $user = $this->userWithPermissions('view clients', 'view workout logs', 'manage workout logs');
        $client = Client::factory()->create();
        $bench = Exercise::factory()->create(['name' => 'Bench press', 'tracks_reps' => true, 'tracks_weight' => true]);
        $plan = TrainingPlan::factory()->create(['client_id' => $client->id]);
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $plan->id, 'name' => 'Day A']);
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $workout->id, 'exercise_id' => $bench->id, 'position' => 1])->save();
        (new TrainingPlanExerciseSet())->forceFill(['training_plan_exercise_id' => $row->id, 'set_number' => 1, 'target_reps' => 8, 'target_weight' => '95.00'])->save();

        Livewire::actingAs($user)->test(Editor::class, ['client' => $client])
            ->call('loadTemplate', 'workout:' . $workout->id)
            ->set('entries.0.sets.0.reps', '10')
            ->set('entries.0.sets.0.weight', '100')
            ->call('save')->assertHasNoErrors();

        $this->actingAs($user)->get(route('workout-logs.show', ['log' => WorkoutLog::sole()->id]))->assertOk()
            ->assertSee(route('clients.show', ['client' => $client->id]), false)
            ->assertSee('bx-arrow-back', false)
            ->assertSee('Set 1')
            ->assertSee('10 reps · 100 lb')
            ->assertSee('Target 8 reps · 95 lb')
            ->assertSee('d-none d-md-block', false);
    }

    public function test_trainer_page_lists_clients_and_groups_for_phones(): void
    {
        $profile = TrainerProfile::factory()->create();
        ClientTrainerAssignment::factory()->create([
            'trainer_profile_id' => $profile->id,
            'client_id' => Client::factory()->create(['name' => 'Ava One'])->id,
            'started_on' => '2026-11-02',
        ]);
        TrainingGroupTrainer::factory()->create([
            'trainer_profile_id' => $profile->id,
            'training_group_id' => TrainingGroup::factory()->create(['name' => 'Bootcamp'])->id,
            'started_on' => '2026-10-05',
        ]);

        $this->actingAs($this->userWithPermissions('view trainers', 'view clients', 'view training groups'))
            ->get(route('trainers.show', ['trainer' => $profile->id]))->assertOk()
            ->assertSee(route('trainers.all'), false)
            ->assertSee('Ava One')->assertSee('Since Nov 02, 2026')
            ->assertSee('Bootcamp')->assertSee('Leading since Oct 05, 2026');
    }

    public function test_exercise_lists_have_phone_tabs_and_outline_actions(): void
    {
        $user = $this->userWithPermissions('view exercises', 'manage exercises');
        $chest = ExerciseListItem::factory()->create(['name' => 'Chest', 'type' => ExerciseListType::Category]);
        ExerciseListItem::factory()->create(['name' => 'Legs', 'type' => ExerciseListType::Category]);
        Exercise::factory()->create(['category_id' => $chest->id]);

        $this->actingAs($user)->get(route('exercises.lists'))->assertOk()
            ->assertSee(ExerciseListType::Category->pluralLabel() . ' (' . ExerciseListItem::where('type', ExerciseListType::Category)->count() . ')')
            ->assertSee('btn btn-sm btn-outline-secondary', false)
            ->assertSee('btn btn-sm btn-outline-danger', false)
            ->assertSee(route('exercises.all'), false);

        $exercise = Exercise::factory()->create(['name' => 'Goblet squat']);
        $this->actingAs($user)->get(route('exercises.show', ['exercise' => $exercise->id]))->assertOk()
            ->assertSee('Goblet squat')->assertSee('bx-arrow-back', false);
    }

    public function test_routine_page_shows_each_set_on_its_own_line(): void
    {
        $user = $this->userWithPermissions('manage routines', 'view exercises');
        $routine = Routine::factory()->create(['owner_id' => $user->id, 'name' => 'Push day']);
        $dips = Exercise::factory()->create(['name' => 'Dips', 'tracks_reps' => true, 'tracks_weight' => true, 'tracks_duration' => false, 'tracks_distance' => false]);
        $row = RoutineExercise::factory()->create(['routine_id' => $routine->id, 'exercise_id' => $dips->id, 'rest_seconds' => 90]);
        foreach ([[12, '35.00'], [10, '37.50']] as $n => [$reps, $weight]) {
            (new RoutineExerciseSet())->forceFill(['routine_exercise_id' => $row->id, 'set_number' => $n + 1, 'target_reps' => $reps, 'target_weight' => $weight])->save();
        }

        $html = $this->actingAs($user)->get(route('routines.show', ['routine' => $routine->id]))->assertOk()
            ->assertSee('Dips')->assertSee('Rest 1:30')
            ->assertSee(route('routines.all'), false)
            ->assertSeeInOrder(['Set 1', '12 reps · 35 lb', 'Set 2', '10 reps · 37.5 lb'])
            ->assertSee('<th>Weight (lb)</th>', false)
            ->getContent();
        $this->assertStringNotContainsString('â€', $html);
    }

    public function test_training_plan_page_shows_each_set_on_its_own_line(): void
    {
        $user = $this->userWithPermissions('view clients', 'view training plans', 'manage training plans', 'view exercises');
        $client = Client::factory()->create();
        $bench = Exercise::factory()->create(['name' => 'Bench press', 'tracks_reps' => true, 'tracks_weight' => true, 'tracks_duration' => false, 'tracks_distance' => false]);
        $plan = TrainingPlan::factory()->create(['client_id' => $client->id]);
        $workout = TrainingPlanWorkout::factory()->create(['training_plan_id' => $plan->id, 'name' => 'Day A']);
        $row = new TrainingPlanExercise();
        $row->forceFill(['training_plan_workout_id' => $workout->id, 'exercise_id' => $bench->id, 'position' => 1, 'rest_seconds' => 60])->save();
        foreach ([[12, '95.00'], [10, '105.00']] as $n => [$reps, $weight]) {
            (new TrainingPlanExerciseSet())->forceFill(['training_plan_exercise_id' => $row->id, 'set_number' => $n + 1, 'target_reps' => $reps, 'target_weight' => $weight])->save();
        }

        $this->actingAs($user)->get(route('training-plans.show', ['plan' => $plan->id]))->assertOk()
            ->assertSee('Bench press')->assertSee('Rest 1:00')
            ->assertSeeInOrder(['Set 1', '12 reps · 95 lb', 'Set 2', '10 reps · 105 lb'])
            ->assertSee('<th>Weight (lb)</th>', false)
            ->assertDontSee('2 sets: 12 / 10 reps');
    }

    public function test_group_progress_has_phone_member_cards_and_prints_the_table(): void
    {
        $group = TrainingGroup::factory()->create(['name' => 'Bootcamp']);
        TrainingGroupMember::factory()->create(['training_group_id' => $group->id, 'client_id' => Client::factory()->create(['name' => 'Ann Ames'])->id]);
        $manager = $this->userWithPermissions('view training groups', 'view clients', 'view progress reports', 'view workout logs');

        $this->actingAs($manager)->get(route('training-groups.progress', ['group' => $group->id]))->assertOk()
            ->assertSee('Group progress: Bootcamp')
            ->assertSee(route('training-groups.show', ['group' => $group->id]), false)
            ->assertSee('d-md-none d-print-none', false)
            ->assertSee('d-none d-md-block d-print-block', false)
            ->assertSee('0 workouts')
            ->assertDontSee('Back to group</a>', false);
    }
}
