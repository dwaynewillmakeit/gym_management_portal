<?php

namespace Database\Factories;

use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrainingGroupTrainer>
 */
class TrainingGroupTrainerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_group_id' => TrainingGroup::factory(),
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
