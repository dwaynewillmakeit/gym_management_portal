<?php

namespace Database\Factories;

use App\Models\TrainerProfile;
use App\Models\TrainingPlan;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrainingSession>
 */
class TrainingSessionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_plan_id' => TrainingPlan::factory(),
            'trainer_profile_id' => TrainerProfile::factory(),
            'session_date' => BusinessDate::today()->addDay(),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'duration_minutes' => 60,
        ];
    }

    public function at(string $start, string $end): static
    {
        return $this->state(['start_time' => $start, 'end_time' => $end]);
    }
}
