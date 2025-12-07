<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_transaction_and_updates_stock(): void
    {
        $category = Category::factory()->create(['location_id' => $this->location->id]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'location_id' => $this->location->id,
            'price' => 20000,
            'stock' => 5,
        ]);

        $payload = [
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
            'paid' => 50000,
        ];

        $response = $this->postJson('/api/v1/transactions', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.total', 40000)
            ->assertJsonPath('data.items.0.productId', $product->id);

        $this->assertDatabaseHas('transactions', ['total' => 40000]);
        $this->assertDatabaseHas('transaction_items', ['product_id' => $product->id, 'qty' => 2]);
        $this->assertDatabaseHas('stock_logs', ['product_id' => $product->id, 'type' => 'out', 'amount' => 2]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 3]);
    }

    public function test_it_validates_paid_amount_on_transaction(): void
    {
        $product = Product::factory()->create([
            'location_id' => $this->location->id,
            'price' => 10000,
            'stock' => 5
        ]);

        $response = $this->postJson('/api/v1/transactions', [
            'items' => [
                ['product_id' => $product->id, 'qty' => 2],
            ],
            'paid' => 10000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['paid']);
    }

    public function test_it_filters_transactions_by_range_and_shows_single_transaction(): void
    {
        Carbon::setTestNow('2024-01-10 10:00:00');
        $product = Product::factory()->create(['location_id' => $this->location->id]);

        $recent = Transaction::factory()->create([
            'created_at' => now()->subDays(2),
            'location_id' => $this->location->id
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $recent->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => $product->price,
            'qty' => 1,
        ]);

        $old = Transaction::factory()->create([
            'created_at' => now()->subDays(15),
            'location_id' => $this->location->id
        ]);
        TransactionItem::factory()->create(['transaction_id' => $old->id]);

        $listResponse = $this->getJson('/api/v1/transactions?range=week');

        $listResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', $recent->code);

        $showResponse = $this->getJson('/api/v1/transactions/' . $recent->code);
        $showResponse->assertOk()
            ->assertJsonPath('data.code', $recent->code)
            ->assertJsonPath('data.items.0.productId', $product->id);

        Carbon::setTestNow();
    }
}
