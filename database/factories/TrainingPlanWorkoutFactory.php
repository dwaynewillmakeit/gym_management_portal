<?php

namespace Database\Factories;

use App\Models\TrainingPlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrainingPlanWorkout>
 */
class TrainingPlanWorkoutFactory extends Factory
{
    public function definition(): array
    {
        return [
            'training_plan_id' => TrainingPlan::factory(),
            'name' => 'Workout ' . fake()->unique()->numberBetween(1, 9999),
            'position' => 1,
        ];
    }
}
