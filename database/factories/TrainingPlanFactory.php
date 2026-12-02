<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\TrainingGroup;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrainingPlan>
 */
class TrainingPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'name' => 'Plan ' . $this->faker->unique()->words(2, true),
            'starts_on' => BusinessDate::today(),
        ];
    }

    public function forGroup(?TrainingGroup $group = null): static
    {
        return $this->state(fn () => [
            'client_id' => null,
            'training_group_id' => $group?->id ?? TrainingGroup::factory(),
        ]);
    }
}
