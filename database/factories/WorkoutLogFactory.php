<?php

namespace Database\Factories;

use App\Models\Client;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\WorkoutLog>
 */
class WorkoutLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'performed_on' => BusinessDate::today(),
            'name' => 'Workout',
        ];
    }
}
