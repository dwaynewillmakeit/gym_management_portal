<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Support\BusinessDate;
use App\Support\Memberships\MembershipPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Membership>
 */
class MembershipFactory extends Factory
{
    public function definition()
    {
        $start = BusinessDate::today();
        $end = MembershipPeriod::endDate('month', 1, $start);

        return [
            'client_id' => Client::factory(),
            'membership_plan_id' => null,
            'plan_name' => 'Monthly',
            'duration_unit' => 'month',
            'duration_value' => 1,
            'standard_price' => '5000.00',
            'agreed_price' => '5000.00',
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'warn_from_date' => MembershipPeriod::warnFrom($end, 7)->format('Y-m-d'),
            'source' => Membership::SOURCE_PURCHASE,
            'created_by' => User::factory(),
        ];
    }

    public function forPlan(MembershipPlan $plan): static
    {
        return $this->state(fn () => [
            'membership_plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'duration_unit' => $plan->duration_unit,
            'duration_value' => $plan->duration_value,
            'standard_price' => $plan->price,
            'agreed_price' => $plan->price,
        ]);
    }

    /** Inclusive period with an explicit warning window. */
    public function period(string $start, string $end, int $warningDays = 7): static
    {
        return $this->state(fn () => [
            'start_date' => $start,
            'end_date' => $end,
            'warn_from_date' => MembershipPeriod::warnFrom(CarbonImmutable::parse($end), $warningDays)->format('Y-m-d'),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'cancelled_at' => now(),
            'cancelled_by' => User::factory(),
            'cancellation_reason' => 'Test cancellation',
        ]);
    }
}
