<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_endpoint_returns_latest_products_with_category(): void
    {
        $category = Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $older = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Lama',
            'created_at' => now()->subDay(),
        ]);
        $newer = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Produk Baru',
            'price' => 250000,
            'stock' => 7,
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/products');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.price', 250000)
            ->assertJsonPath('data.0.stock', 7)
            ->assertJsonPath('data.0.category.slug', 'elektronik')
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_products_search_is_case_insensitive_and_handles_empty_results(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Headphone Studio']);
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Cangkir Keramik']);

        $this->getJson('/api/products?search=headphone')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Headphone Studio');

        $this->getJson('/api/products?search=tidak_ada_sama_sekali')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_products_search_escapes_percent_and_underscore_wildcards(): void
    {
        $category = Category::factory()->create();
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Kaos 100% Katun']);
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Kabel USB_C']);
        Product::factory()->create(['category_id' => $category->id, 'name' => 'Lampu Meja']);

        $this->getJson('/api/products?search=%25')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kaos 100% Katun');

        $this->getJson('/api/products?search=_')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Kabel USB_C');
    }

    public function test_products_filter_by_category_slug_and_nonexistent_category(): void
    {
        $electronics = Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);
        $kitchen = Category::factory()->create(['name' => 'Dapur', 'slug' => 'dapur']);

        Product::factory()->create(['category_id' => $electronics->id, 'name' => 'Speaker Mini']);
        Product::factory()->create(['category_id' => $kitchen->id, 'name' => 'Cangkir Hitam']);

        $this->getJson('/api/products?category=elektronik')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Speaker Mini');

        $this->getJson('/api/products?category=kategori-tidak-ada')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_product_detail_returns_product_and_404_when_missing(): void
    {
        $product = Product::factory()->create(['name' => 'Lampu Meja']);

        $this->getJson('/api/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.name', 'Lampu Meja');

        $this->getJson('/api/products/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
