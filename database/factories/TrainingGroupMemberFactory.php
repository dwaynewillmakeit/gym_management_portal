<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrainingGroupMember>
 */
class TrainingGroupMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_group_id' => TrainingGroup::factory(),
            'client_id' => Client::factory(),
            'joined_on' => BusinessDate::today()->subMonth()->format('Y-m-d'),
            'created_by' => User::factory(),
        ];
    }

    public function left(?string $on = null): static
    {
        return $this->state(['left_on' => $on ?? BusinessDate::today()->format('Y-m-d'), 'left_reason' => 'Moved']);
    }
}
