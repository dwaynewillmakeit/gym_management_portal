<?php

namespace Database\Factories;

use App\Enums\ExerciseListType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExerciseListItem>
 */
class ExerciseListItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => ExerciseListType::Category,
            'name' => 'Test ' . $this->faker->unique()->words(2, true),
            'is_active' => true,
        ];
    }

    public function ofType(ExerciseListType $type): static
    {
        return $this->state(['type' => $type]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
