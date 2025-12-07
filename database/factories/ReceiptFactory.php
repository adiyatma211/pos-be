<?php

namespace Database\Factories;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Receipt>
 */
class ReceiptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $transaction = Transaction::factory()->create();
        $filename = 'struk-' . Str::slug($transaction->code) . '-' . now()->format('YmdHis') . '.pdf';
        
        return [
            'transaction_id' => $transaction->id,
            'location_id' => $transaction->location_id,
            'filename' => $filename,
            'path' => 'receipts/' . now()->format('Y/m/d') . '/' . $filename,
            'file_hash' => hash('sha256', fake()->text),
            'file_size' => fake()->numberBetween(1000, 50000),
            'generated_at' => now(),
        ];
    }
}