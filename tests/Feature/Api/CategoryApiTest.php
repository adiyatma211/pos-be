<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_default_category_when_empty(): void
    {
        $response = $this->getJson('/api/v1/categories');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Umum');

        $this->assertDatabaseHas('categories', ['name' => 'Umum']);
    }

    public function test_it_creates_category(): void
    {
        $payload = ['name' => 'Minuman'];

        $response = $this->postJson('/api/v1/categories', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Minuman');

        $this->assertDatabaseHas('categories', ['name' => 'Minuman']);
    }

    public function test_it_updates_category(): void
    {
        $category = Category::factory()->create(['name' => 'Lama']);

        $response = $this->patchJson('/api/v1/categories/' . $category->id, ['name' => 'Baru']);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Baru');

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Baru']);
    }

    public function test_it_prevents_deleting_category_with_products(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id]);

        $response = $this->deleteJson('/api/v1/categories/' . $category->id);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Kategori masih digunakan oleh produk aktif.');
    }

    public function test_it_requires_remaining_category_before_delete(): void
    {
        $category = Category::factory()->create();

        $response = $this->deleteJson('/api/v1/categories/' . $category->id);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Setidaknya harus ada satu kategori aktif.');
    }
}
