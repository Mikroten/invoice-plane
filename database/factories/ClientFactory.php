<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->boolean(70) ? fake()->company() : fake()->name(),
            'email' => fake()->optional(0.9)->safeEmail(),
            'phone' => fake()->optional(0.6)->phoneNumber(),
            'tax_id' => fake()->optional(0.5)->numerify('########'),
            'address' => fake()->optional(0.6)->address(),
            'notes' => null,
        ];
    }
}
