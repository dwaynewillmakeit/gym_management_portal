<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MembershipPlan>
 */
class MembershipPlanFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => 'Monthly ' . $this->faker->unique()->numberBetween(1, 99999),
            'description' => null,
            'duration_unit' => 'month',
            'duration_value' => 1,
            'price' => '5000.00',
            'expiry_warning_days' => 7,
            'is_active' => true,
            'created_by' => User::factory(),
        ];
    }

    public function daily(): static
    {
        return $this->state(fn () => [
            'name' => 'Daily ' . $this->faker->unique()->numberBetween(1, 99999),
            'duration_unit' => 'day', 'price' => '500.00', 'expiry_warning_days' => 0,
        ]);
    }

    public function weekly(): static
    {
        return $this->state(fn () => [
            'name' => 'Weekly ' . $this->faker->unique()->numberBetween(1, 99999),
            'duration_unit' => 'week', 'price' => '2000.00', 'expiry_warning_days' => 2,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
