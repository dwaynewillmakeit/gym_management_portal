<?php

namespace Database\Factories;

use App\Enums\FinanceType;
use App\Models\FinanceCategory;
use App\Models\User;
use App\Support\BusinessDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Expense by default; use income() for an other-income entry.
 *
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FinanceTransaction>
 */
class FinanceTransactionFactory extends Factory
{
    public function definition()
    {
        return [
            'type' => FinanceType::Expense,
            'finance_category_id' => FinanceCategory::factory(),
            'occurred_on' => BusinessDate::today()->format('Y-m-d'),
            'amount' => '1000.00',
            'method' => 'cash',
            'party' => null,
            'reference' => null,
            'description' => $this->faker->sentence(3),
            'notes' => null,
            'created_by' => User::factory(),
        ];
    }

    public function income(): static
    {
        return $this->state(fn () => [
            'type' => FinanceType::Income,
            'finance_category_id' => FinanceCategory::factory()->income(),
        ]);
    }
}
