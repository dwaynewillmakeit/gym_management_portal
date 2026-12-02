<?php

namespace App\Actions\Trainers;

use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;

/**
 * Deactivates a trainer and ends all their current client assignments today
 * (decisions R28), in one transaction. Returns how many assignments ended.
 */
class DeactivateTrainer
{
    public const END_REASON = 'Trainer deactivated';

    public function handle(User $actor, TrainerProfile $trainer): int
    {
        return DB::transaction(function () use ($actor, $trainer) {
            $trainer = TrainerProfile::whereKey($trainer->id)->lockForUpdate()->firstOrFail();

            $today = BusinessDate::today();
            $ended = 0;

            foreach ($trainer->currentAssignments()->get() as $assignment) {
                $assignment->forceFill([
                    // Never end before it started (e.g. one starting today).
                    'ended_on' => $assignment->started_on->greaterThan($today) ? $assignment->started_on : $today,
                    'end_reason' => self::END_REASON,
                    'ended_by' => $actor->id,
                ])->save();
                $ended++;
            }

            if ($trainer->is_active) {
                $trainer->is_active = false;
                $trainer->save();
            }

            return $ended;
        });
    }
}
