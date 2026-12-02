<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PaymentRecord>
 */
class PaymentRecordFactory extends Factory
{
    public function definition()
    {
        $start = now()->startOfMonth();

        return [
            'client_id' => Client::factory(),
            'date_paid' => $start->format('Y-m-d'),
            'period_start' => $start->format('Y-m-d'),
            'period_end' => $start->copy()->endOfMonth()->format('Y-m-d'),
            'amount' => 5000,
            'created_by' => User::factory(),
        ];
    }
}
