<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_products_with_filters(): void
    {
        $food = Category::factory()->create(['name' => 'Makanan']);
        $drink = Category::factory()->create(['name' => 'Minuman']);

        Product::factory()->count(2)->create(['category_id' => $food->id, 'name' => 'Nasi Padang']);
        $tea = Product::factory()->create(['category_id' => $drink->id, 'name' => 'Es Teh Manis']);

        $response = $this->getJson('/api/v1/products?category_id=' . $drink->id . '&search=teh');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tea->id);
    }

    public function test_it_creates_product(): void
    {
        $category = Category::factory()->create();
        $payload = [
            'name' => 'Keripik Balado',
            'price' => 15000,
            'stock' => 20,
            'photo' => 'https://example.com/photo.jpg',
            'category_id' => $category->id,
        ];

        $response = $this->postJson('/api/v1/products', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Keripik Balado');

        $this->assertDatabaseHas('products', ['name' => 'Keripik Balado', 'category_id' => $category->id]);
    }

    public function test_it_updates_product(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['name' => 'Produk Lama']);

        $response = $this->patchJson('/api/v1/products/' . $product->id, [
            'name' => 'Produk Baru',
            'price' => 99000,
            'stock' => 7,
            'photo' => null,
            'category_id' => $category->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Produk Baru');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Produk Baru', 'stock' => 7]);
    }

    public function test_it_prevents_deleting_product_with_transactions(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $transaction = Transaction::factory()->create();
        $transaction->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => $product->price,
            'qty' => 1,
        ]);

        $response = $this->deleteJson('/api/v1/products/' . $product->id);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Produk tidak dapat dihapus karena sudah pernah dijual.');
    }
}
