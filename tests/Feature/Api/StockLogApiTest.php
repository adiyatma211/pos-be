<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockLogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_stock_logs_with_limit(): void
    {
        $product = Product::factory()->create();
        StockLog::factory()->count(3)->create(['product_id' => $product->id]);

        $response = $this->getJson('/api/v1/stock-logs?limit=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_it_creates_stock_adjustment_in(): void
    {
        $product = Product::factory()->create(['stock' => 5]);

        $response = $this->postJson('/api/v1/stock-logs', [
            'product_id' => $product->id,
            'type' => 'in',
            'amount' => 3,
            'note' => 'Restock',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.amount', 3)
            ->assertJsonPath('data.type', 'in');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 8]);
        $this->assertDatabaseHas('stock_logs', ['product_id' => $product->id, 'amount' => 3, 'type' => 'in']);
    }

    public function test_it_blocks_stock_adjustment_when_stock_not_enough(): void
    {
        $product = Product::factory()->create(['stock' => 2]);

        $response = $this->postJson('/api/v1/stock-logs', [
            'product_id' => $product->id,
            'type' => 'out',
            'amount' => 5,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }
}
