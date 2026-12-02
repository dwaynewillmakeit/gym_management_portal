<?php

namespace App\Actions\TrainingGroups;

use App\Models\Client;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds a client to a training group (decisions C36, C37). The group row is
 * locked so two staff can't overfill it. Permission is checked by the
 * caller; these rules apply to everyone, admins included.
 */
class AddGroupMember
{
    public function handle(TrainingGroup $group, Client $client, CarbonImmutable $joinedOn): TrainingGroupMember
    {
        return DB::transaction(function () use ($group, $client, $joinedOn) {
            $group = TrainingGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if (! $group->is_active) {
                throw ValidationException::withMessages(['memberSearch' => 'Reactivate this group before adding members.']);
            }
            if (! $client->fresh()->isActive()) {
                throw ValidationException::withMessages(['memberSearch' => "{$client->name} is inactive. Reactivate the client first."]);
            }
            if ($group->currentMembers()->where('client_id', $client->id)->exists()) {
                throw ValidationException::withMessages(['memberSearch' => "{$client->name} is already in this group."]);
            }
            if ($group->isFull()) {
                throw ValidationException::withMessages(['memberSearch' => "This group is full ({$group->capacity} members)."]);
            }

            $member = new TrainingGroupMember();
            $member->forceFill([
                'training_group_id' => $group->id,
                'client_id' => $client->id,
                'joined_on' => $joinedOn,
            ])->save();

            return $member;
        });
    }
}
