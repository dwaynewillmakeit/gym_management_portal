<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'start_date' => $this->faker->dateTimeBetween('-1 year')->format('Y-m-d'),
            'telephone' => $this->faker->numerify('876-###-####'),
            'dob' => $this->faker->dateTimeBetween('-60 years', '-16 years')->format('Y-m-d'),
            'email' => $this->faker->unique()->safeEmail(),
            'emergency_contact_name' => $this->faker->name(),
            'emergency_contact_number' => $this->faker->numerify('876-###-####'),
            'street' => $this->faker->streetAddress(),
            'town' => $this->faker->city(),
            'parish' => $this->faker->randomElement(['Kingston', 'St. Andrew', 'St. Catherine', 'Clarendon']),
            'is_on_diet_plan' => false,
            'diet_plan_description' => null,
            'bmi' => '24',
            'bone' => '3',
            'muscle' => '40',
            'fat' => '20',
            'water' => '55',
            'body_type' => 'endomorph',
            'workout_plan' => 'Strength',
            'target_areas' => 'Arms,Legs',
            'personal_training' => 'No',
            'created_by' => User::factory(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => [
            'status' => 'inactive',
            'status_changed_at' => now(),
            'inactive_reason' => 'Moved away',
        ]);
    }

    /** A client created after MVP 02: no legacy measurement strings on the client row. */
    public function withoutLegacyMeasurements(): static
    {
        return $this->state(fn () => ['bmi' => null, 'bone' => null, 'muscle' => null, 'fat' => null, 'water' => null]);
    }
}
