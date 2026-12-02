<?php

namespace Database\Factories;

use App\Models\ExerciseListItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Exercise>
 */
class ExerciseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Exercise ' . $this->faker->unique()->words(3, true),
            'category_id' => ExerciseListItem::factory(),
            'tracks_reps' => true,
            'tracks_weight' => true,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
