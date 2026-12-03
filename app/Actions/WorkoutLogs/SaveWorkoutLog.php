<?php

namespace App\Actions\WorkoutLogs;

use App\Models\Client;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use App\Models\WorkoutLogExercise;
use App\Models\WorkoutLogSet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a workout log with its exercise and set rows (R44: rows
 * replaced on save). A new log started from a session marks the session
 * completed (C55); the session row is locked so it gets only one log.
 */
class SaveWorkoutLog
{
    /**
     * @param array $log ['performed_on', 'name', 'notes', 'training_plan_id', 'training_plan_workout_id']
     * @param array $exercises [['exercise_id', 'training_plan_exercise_id', 'notes', 'sets' => [[column => value]]]]
     */
    public function handle(Client $client, ?WorkoutLog $existing, array $log, array $exercises, ?TrainingSession $session = null): WorkoutLog
    {
        return DB::transaction(function () use ($client, $existing, $log, $exercises, $session) {
            if ($existing === null && $session !== null) {
                $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
                if ($session->status !== TrainingSession::STATUS_SCHEDULED) {
                    throw ValidationException::withMessages([
                        'session' => 'This session was already logged or cancelled.',
                    ]);
                }
            }

            $record = $existing ?? new WorkoutLog();
            $record->forceFill($log + ['client_id' => $client->id]);
            if ($existing === null && $session !== null) {
                $record->training_session_id = $session->id;
            }
            $record->save();

            if ($existing !== null) {
                $old = $record->exercises()->pluck('id');
                WorkoutLogSet::whereIn('workout_log_exercise_id', $old)->delete();
                WorkoutLogExercise::whereIn('id', $old)->delete();
            }

            foreach (array_values($exercises) as $i => $row) {
                $exercise = new WorkoutLogExercise();
                $exercise->forceFill([
                    'workout_log_id' => $record->id,
                    'exercise_id' => $row['exercise_id'],
                    'training_plan_exercise_id' => $row['training_plan_exercise_id'],
                    'position' => $i + 1,
                    'notes' => $row['notes'],
                ])->save();

                foreach (array_values($row['sets']) as $j => $set) {
                    (new WorkoutLogSet())->forceFill($set + [
                        'workout_log_exercise_id' => $exercise->id,
                        'set_number' => $j + 1,
                    ])->save();
                }
            }

            if ($existing === null && $session !== null) {
                $session->forceFill(['status' => TrainingSession::STATUS_COMPLETED])->save();
            }

            return $record;
        });
    }

    /**
     * Soft-deletes the log. Its session (if any) goes back to scheduled once no
     * other log from it remains (group sessions keep one log per member, C60).
     */
    public function delete(WorkoutLog $log): void
    {
        DB::transaction(function () use ($log) {
            $session = $log->training_session_id
                ? TrainingSession::whereKey($log->training_session_id)->lockForUpdate()->first()
                : null;

            $log->delete();

            if ($session?->isCompleted() && ! WorkoutLog::where('training_session_id', $session->id)->exists()) {
                $session->forceFill(['status' => TrainingSession::STATUS_SCHEDULED])->save();
            }
        });
    }
}
