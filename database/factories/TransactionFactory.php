<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(10_000, 250_000);
        $paid = $total + fake()->numberBetween(0, 50_000);

        return [
            'code' => 'TRX-' . strtoupper(Str::random(8)),
            'subtotal' => $total,
            'total' => $total,
            'paid' => $paid,
            'change' => $paid - $total,
            'location_id' => \App\Models\Location::factory(),
        ];
    }
}
