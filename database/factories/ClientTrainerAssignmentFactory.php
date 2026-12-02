<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\TrainerProfile;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ClientTrainerAssignment>
 */
class ClientTrainerAssignmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'trainer_profile_id' => TrainerProfile::factory(),
            'started_on' => BusinessDate::today()->subMonth()->format('Y-m-d'),
            'created_by' => User::factory(),
        ];
    }

    public function ended(?string $on = null): static
    {
        return $this->state(['ended_on' => $on ?? BusinessDate::today()->format('Y-m-d'), 'end_reason' => 'Finished']);
    }
}
