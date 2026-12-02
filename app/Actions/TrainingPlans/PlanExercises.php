<?php

namespace App\Actions\TrainingPlans;

use App\Models\Routine;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Exercises inside a plan workout (C43, R35, R38): save with set rows, move,
 * remove. The workout is always loaded through the plan. Permission is
 * checked by the caller.
 */
class PlanExercises
{
    /** @param array{exercise_id:int, rest_seconds:?int, notes:?string, sets:array<int, array>} $values */
    public function save(TrainingPlan $plan, int $workoutId, ?int $rowId, array $values): TrainingPlanExercise
    {
        return DB::transaction(function () use ($plan, $workoutId, $rowId, $values) {
            $plan = PlanWorkouts::lock($plan);
            $workout = $plan->workouts()->findOrFail($workoutId);

            if ($rowId) {
                $row = $workout->exercises()->findOrFail($rowId);
            } else {
                if ($workout->exercises()->count() >= Routine::MAX_EXERCISES) {
                    throw ValidationException::withMessages([
                        'form.exercise_id' => 'A workout can have at most ' . Routine::MAX_EXERCISES . ' exercises.',
                    ]);
                }
                $row = new TrainingPlanExercise();
                $row->training_plan_workout_id = $workout->id;
                $row->position = (int) $workout->exercises()->max('position') + 1;
            }

            $row->forceFill([
                'exercise_id' => $values['exercise_id'],
                'rest_seconds' => $values['rest_seconds'],
                'notes' => $values['notes'],
            ])->save();

            $row->sets()->delete();
            foreach (array_values($values['sets']) as $i => $set) {
                $model = new TrainingPlanExerciseSet();
                $model->forceFill($set + [
                    'training_plan_exercise_id' => $row->id,
                    'set_number' => $i + 1,
                ])->save();
            }

            $plan->touch();

            return $row;
        });
    }

    public function move(TrainingPlan $plan, int $workoutId, int $rowId, int $direction): void
    {
        DB::transaction(function () use ($plan, $workoutId, $rowId, $direction) {
            $plan = PlanWorkouts::lock($plan);
            $workout = $plan->workouts()->findOrFail($workoutId);
            $ids = PlanWorkouts::swap($workout->exercises()->pluck('id')->all(), $rowId, $direction);
            PlanWorkouts::renumber($workout->exercises(), $ids);
            $plan->touch();
        });
    }

    public function remove(TrainingPlan $plan, int $workoutId, int $rowId): void
    {
        DB::transaction(function () use ($plan, $workoutId, $rowId) {
            $plan = PlanWorkouts::lock($plan);
            $workout = $plan->workouts()->findOrFail($workoutId);
            $workout->exercises()->findOrFail($rowId)->delete();
            PlanWorkouts::renumber($workout->exercises(), $workout->exercises()->pluck('id')->all());
            $plan->touch();
        });
    }
}
