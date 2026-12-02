<?php

namespace App\Actions\Trainers;

use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Support\Facades\DB;

/**
 * Deactivates a trainer and ends all their current client and group
 * assignments today (decisions R28, MVP 05), in one transaction. Returns how
 * many client assignments ended.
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

            $end = function ($row) use ($actor, $today) {
                $row->forceFill([
                    // Never end before it started.
                    'ended_on' => $row->started_on->greaterThan($today) ? $row->started_on : $today,
                    'end_reason' => self::END_REASON,
                    'ended_by' => $actor->id,
                ])->save();
            };

            foreach ($trainer->currentAssignments()->get() as $assignment) {
                $end($assignment);
                $ended++;
            }
            foreach ($trainer->groupAssignments()->current()->get() as $groupRow) {
                $end($groupRow);
            }

            if ($trainer->is_active) {
                $trainer->is_active = false;
                $trainer->save();
            }

            return $ended;
        });
    }
}
