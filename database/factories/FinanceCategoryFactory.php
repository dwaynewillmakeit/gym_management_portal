<?php

namespace Database\Factories;

use App\Enums\FinanceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FinanceCategory>
 */
class FinanceCategoryFactory extends Factory
{
    public function definition()
    {
        return [
            'type' => FinanceType::Expense,
            'name' => 'Category ' . $this->faker->unique()->numberBetween(1, 999999),
            'is_active' => true,
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => ['type' => FinanceType::Income]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
