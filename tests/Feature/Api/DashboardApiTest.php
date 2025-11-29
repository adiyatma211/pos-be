<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_summary_metrics(): void
    {
        Carbon::setTestNow('2024-05-10 09:00:00');

        $product = Product::factory()->create(['price' => 10000, 'stock' => 50, 'name' => 'Indomie']);

        $today = Transaction::factory()->create([
            'subtotal' => 20000,
            'total' => 20000,
            'paid' => 50000,
            'change' => 30000,
            'created_at' => now(),
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $today->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'qty' => 2,
        ]);

        $week = Transaction::factory()->create([
            'subtotal' => 50000,
            'total' => 50000,
            'paid' => 60000,
            'change' => 10000,
            'created_at' => now()->subDays(2),
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $week->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'qty' => 5,
        ]);

        $older = Transaction::factory()->create([
            'subtotal' => 30000,
            'total' => 30000,
            'paid' => 35000,
            'change' => 5000,
            'created_at' => now()->subDays(8),
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $older->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => 10000,
            'qty' => 3,
        ]);

        $response = $this->getJson('/api/v1/dashboard/summary');

        $response->assertOk()
            ->assertJson(function (AssertableJson $json) {
                $json->where('todayTransactionsCount', 1)
                    ->where('todayRevenue', 20000)
                    ->where('topProduct', 'Indomie')
                    ->where('totalRevenue', 100000)
                    ->where('averageOrder', 33333)
                    ->has('weeklyTrend', 7)
                    ->where('maxWeeklyTotal', 50000)
                    ->has('latestTransactions', 3)
                    ->etc();
            });

        Carbon::setTestNow();
    }
}
