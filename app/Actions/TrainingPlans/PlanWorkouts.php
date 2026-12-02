<?php

namespace App\Actions\TrainingPlans;

use App\Models\Routine;
use App\Models\TrainingPlan;
use App\Models\TrainingPlanExercise;
use App\Models\TrainingPlanExerciseSet;
use App\Models\TrainingPlanWorkout;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Workouts in a plan (C47, C48, R38): add (optionally copying a routine),
 * rename, move, remove, keeping positions 1..n. The plan row is locked for
 * every change. Permission is checked by the caller.
 */
class PlanWorkouts
{
    public static function lock(TrainingPlan $plan): TrainingPlan
    {
        return TrainingPlan::whereKey($plan->id)->lockForUpdate()->firstOrFail();
    }

    /** Adds a workout; with a routine, copies its current exercises and set targets (snapshot, C47). */
    public function add(TrainingPlan $plan, string $name, ?Routine $routine = null): TrainingPlanWorkout
    {
        return DB::transaction(function () use ($plan, $name, $routine) {
            $plan = self::lock($plan);

            if ($plan->workouts()->count() >= TrainingPlan::MAX_WORKOUTS) {
                throw ValidationException::withMessages([
                    'workoutName' => 'A plan can have at most ' . TrainingPlan::MAX_WORKOUTS . ' workouts.',
                ]);
            }

            $workout = new TrainingPlanWorkout();
            $workout->forceFill([
                'training_plan_id' => $plan->id,
                'name' => $name,
                'position' => (int) $plan->workouts()->max('position') + 1,
                'source_routine_id' => $routine?->id,
            ])->save();

            if ($routine) {
                $rows = $routine->exercises()->with('sets')->get();
                foreach ($rows as $i => $source) {
                    $copy = new TrainingPlanExercise();
                    $copy->forceFill([
                        'training_plan_workout_id' => $workout->id,
                        'exercise_id' => $source->exercise_id,
                        'position' => $i + 1,
                        'rest_seconds' => $source->rest_seconds,
                        'notes' => $source->notes,
                    ])->save();

                    foreach ($source->setTargets() as $n => $targets) {
                        $set = new TrainingPlanExerciseSet();
                        $set->forceFill($targets + [
                            'training_plan_exercise_id' => $copy->id,
                            'set_number' => $n + 1,
                        ])->save();
                    }
                }
            }

            $plan->touch();

            return $workout;
        });
    }

    public function rename(TrainingPlan $plan, int $workoutId, string $name): void
    {
        DB::transaction(function () use ($plan, $workoutId, $name) {
            $plan = self::lock($plan);
            $plan->workouts()->findOrFail($workoutId)->forceFill(['name' => $name])->save();
            $plan->touch();
        });
    }

    /** $direction: -1 moves up, 1 moves down. */
    public function move(TrainingPlan $plan, int $workoutId, int $direction): void
    {
        DB::transaction(function () use ($plan, $workoutId, $direction) {
            $plan = self::lock($plan);
            $ids = self::swap($plan->workouts()->pluck('id')->all(), $workoutId, $direction);
            self::renumber($plan->workouts(), $ids);
            $plan->touch();
        });
    }

    /** Soft-deletes the workout (its exercises stay with it) and renumbers the rest. */
    public function remove(TrainingPlan $plan, int $workoutId): void
    {
        DB::transaction(function () use ($plan, $workoutId) {
            $plan = self::lock($plan);
            $plan->workouts()->findOrFail($workoutId)->delete();
            self::renumber($plan->workouts(), $plan->workouts()->pluck('id')->all());
            $plan->touch();
        });
    }

    /** Swaps $id with its neighbour; 404 when $id isn't in the list. */
    public static function swap(array $ids, int $id, int $direction): array
    {
        $index = array_search($id, $ids, true);
        if ($index === false) {
            abort(404);
        }

        $target = $index + ($direction < 0 ? -1 : 1);
        if ($target >= 0 && $target < count($ids)) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        }

        return $ids;
    }

    /** Sets position 1..n in the given order. $relation: a HasMany builder. */
    public static function renumber($relation, array $ids): void
    {
        foreach (array_values($ids) as $i => $id) {
            (clone $relation)->whereKey($id)->update(['position' => $i + 1]);
        }
    }
}
