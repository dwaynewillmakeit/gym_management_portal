<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProgressReport>
 */
class ProgressReportFactory extends Factory
{
    public function definition()
    {
        return [
            'client_id' => Client::factory(),
            'date' => $this->faker->dateTimeBetween('-6 months')->format('Y-m-d'),
            'weight' => (string) $this->faker->numberBetween(120, 260),
            'waist' => (string) $this->faker->numberBetween(24, 48),
            'thigh' => (string) $this->faker->numberBetween(18, 32),
            'leg' => (string) $this->faker->numberBetween(12, 20),
            'arm' => (string) $this->faker->numberBetween(10, 18),
            'bust' => (string) $this->faker->numberBetween(30, 48),
            'created_by' => User::factory(),
        ];
    }
}
