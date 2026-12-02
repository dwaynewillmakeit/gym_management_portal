<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ClientNote>
 */
class ClientNoteFactory extends Factory
{
    public function definition()
    {
        return [
            'client_id' => Client::factory(),
            'body' => $this->faker->sentence(),
            'created_by' => User::factory(),
        ];
    }
}
