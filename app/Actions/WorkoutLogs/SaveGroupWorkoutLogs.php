<?php

namespace App\Actions\WorkoutLogs;

use App\Models\Client;
use App\Models\TrainingSession;
use App\Models\WorkoutLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Saves one workout log per member present at a group workout (C58–C60).
 * With a session, the session row is locked, members already logged for it
 * are refused, and the session is marked completed.
 */
class SaveGroupWorkoutLogs
{
    public function __construct(private SaveWorkoutLog $saveLog)
    {
    }

    /**
     * @param array $log ['performed_on', 'name', 'training_plan_id', 'training_plan_workout_id']
     * @param array $members [clientId => ['notes' => ?string, 'exercises' => [...as SaveWorkoutLog]]]
     * @return Collection<int, WorkoutLog>
     */
    public function handle(array $log, array $members, ?TrainingSession $session = null): Collection
    {
        return DB::transaction(function () use ($log, $members, $session) {
            if ($session !== null) {
                $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
                if ($session->isCancelled()) {
                    throw ValidationException::withMessages(['session' => 'This session was cancelled.']);
                }

                $logged = WorkoutLog::where('training_session_id', $session->id)
                    ->whereIn('client_id', array_keys($members))
                    ->with('client:id,name')
                    ->get();
                if ($logged->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'session' => $logged->pluck('client.name')->join(', ') . ' already logged for this session. Reload the page.',
                    ]);
                }
            }

            $clients = Client::whereKey(array_keys($members))->get()->keyBy('id');
            $saved = collect();
            foreach ($members as $clientId => $member) {
                $saved->push($this->saveLog->handle($clients->get($clientId), null, $log + [
                    'notes' => $member['notes'],
                    'training_session_id' => $session?->id,
                ], $member['exercises']));
            }

            if ($session !== null && $session->status === TrainingSession::STATUS_SCHEDULED) {
                $session->forceFill(['status' => TrainingSession::STATUS_COMPLETED])->save();
            }

            return $saved;
        });
    }
}
