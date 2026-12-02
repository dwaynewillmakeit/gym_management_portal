<?php

namespace App\Actions\Routines;

use App\Models\Routine;
use App\Models\RoutineExercise;
use App\Models\RoutineExerciseSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds or updates one routine exercise and replaces its set rows (C43, R35).
 * The routine row is locked so positions stay consistent. Permission is
 * checked by the caller; these rules apply to everyone, admins included.
 */
class SaveRoutineExercise
{
    /** @param array{exercise_id:int, rest_seconds:?int, notes:?string, sets:array<int, array>} $values */
    public function handle(Routine $routine, ?RoutineExercise $row, array $values): RoutineExercise
    {
        return DB::transaction(function () use ($routine, $row, $values) {
            $routine = RoutineOrder::lockEditable($routine);

            if (! $row) {
                if ($routine->exercises()->count() >= Routine::MAX_EXERCISES) {
                    throw ValidationException::withMessages([
                        'form.exercise_id' => 'A routine can have at most ' . Routine::MAX_EXERCISES . ' exercises.',
                    ]);
                }
                $row = new RoutineExercise();
                $row->routine_id = $routine->id;
                $row->position = (int) $routine->exercises()->max('position') + 1;
            } elseif ((int) $row->routine_id !== (int) $routine->id) {
                abort(404);
            }

            $row->forceFill([
                'exercise_id' => $values['exercise_id'],
                'rest_seconds' => $values['rest_seconds'],
                'notes' => $values['notes'],
            ])->save();

            $row->sets()->delete();
            foreach (array_values($values['sets']) as $i => $set) {
                $model = new RoutineExerciseSet();
                $model->forceFill($set + [
                    'routine_exercise_id' => $row->id,
                    'set_number' => $i + 1,
                ])->save();
            }

            $routine->touch();

            return $row;
        });
    }
}
