<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\StockLog>
 */
class StockLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'transaction_id' => fake()->optional(0.7)->randomNumber(), // 70% chance of having transaction_id
            'type' => fake()->randomElement(['in', 'out']),
            'amount' => fake()->numberBetween(1, 25),
            'note' => fake()->sentence(),
            'location_id' => \App\Models\Location::factory(),
        ];
    }
}
