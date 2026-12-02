<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\BodyAssessment>
 */
class BodyAssessmentFactory extends Factory
{
    public function definition()
    {
        return [
            'client_id' => Client::factory(),
            'assessed_on' => $this->faker->dateTimeBetween('-6 months', '-1 day')->format('Y-m-d'),
            'is_initial' => false,
            'weight' => (string) $this->faker->numberBetween(120, 260),
            'waist' => (string) $this->faker->numberBetween(24, 48),
            'arm' => (string) $this->faker->numberBetween(10, 18),
            'created_by' => User::factory(),
        ];
    }

    public function initial(): static
    {
        return $this->state(fn () => ['is_initial' => true]);
    }
}
