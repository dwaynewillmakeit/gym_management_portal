<?php

namespace App\Actions\Trainers;

use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Assigns a trainer to a client (decisions C33, R28). A client may have
 * several current trainers, but not the same trainer twice. Permission is
 * checked by the caller; these rules apply to everyone, admins included.
 * Error keys match the client profile's Trainers card fields.
 */
class AssignTrainer
{
    public function handle(Client $client, TrainerProfile $trainer, CarbonImmutable $startedOn): ClientTrainerAssignment
    {
        return DB::transaction(function () use ($client, $trainer, $startedOn) {
            // Lock the client so two clicks can't create the same assignment twice.
            $client = Client::whereKey($client->id)->lockForUpdate()->firstOrFail();
            $trainer = TrainerProfile::with('user')->whereKey($trainer->id)->lockForUpdate()->firstOrFail();

            if (! $client->isActive()) {
                throw ValidationException::withMessages(['assignTrainerId' => 'Reactivate this client before assigning a trainer.']);
            }
            if (! $trainer->isAssignable()) {
                throw ValidationException::withMessages(['assignTrainerId' => 'This trainer is inactive and cannot take new clients.']);
            }
            if ($client->trainerAssignments()->current()->where('trainer_profile_id', $trainer->id)->exists()) {
                throw ValidationException::withMessages(['assignTrainerId' => 'This trainer is already assigned to this client.']);
            }

            $assignment = new ClientTrainerAssignment();
            $assignment->forceFill([
                'client_id' => $client->id,
                'trainer_profile_id' => $trainer->id,
                'started_on' => $startedOn,
            ])->save();

            return $assignment;
        });
    }
}
