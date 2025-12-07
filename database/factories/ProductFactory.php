<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'price' => fake()->numberBetween(2_000, 250_000),
            'stock' => fake()->numberBetween(0, 200),
            'photo_url' => fake()->optional()->imageUrl(),
            'category_id' => Category::factory(),
            'location_id' => \App\Models\Location::factory(),
        ];
    }
}
