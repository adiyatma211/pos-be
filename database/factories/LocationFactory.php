<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'code' => 'LOC-' . strtoupper(fake()->unique()->randomNumber(6)),
            'address' => fake()->address(),
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'tax_rate' => 0.1100,
            'is_active' => true,
        ];
    }
}