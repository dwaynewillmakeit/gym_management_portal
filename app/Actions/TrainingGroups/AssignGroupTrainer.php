<?php

namespace App\Actions\TrainingGroups;

use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupTrainer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Assigns a trainer to a training group (C34): several per group, not the same one twice. */
class AssignGroupTrainer
{
    public function handle(TrainingGroup $group, TrainerProfile $trainer, CarbonImmutable $startedOn): TrainingGroupTrainer
    {
        return DB::transaction(function () use ($group, $trainer, $startedOn) {
            $group = TrainingGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();
            $trainer = TrainerProfile::with('user')->findOrFail($trainer->id);

            if (! $group->is_active) {
                throw ValidationException::withMessages(['trainerId' => 'Reactivate this group before assigning trainers.']);
            }
            if (! $trainer->isAssignable()) {
                throw ValidationException::withMessages(['trainerId' => 'This trainer is inactive and cannot lead groups.']);
            }
            if ($group->currentTrainers()->where('trainer_profile_id', $trainer->id)->exists()) {
                throw ValidationException::withMessages(['trainerId' => 'This trainer already leads this group.']);
            }

            $row = new TrainingGroupTrainer();
            $row->forceFill([
                'training_group_id' => $group->id,
                'trainer_profile_id' => $trainer->id,
                'started_on' => $startedOn,
            ])->save();

            return $row;
        });
    }
}
