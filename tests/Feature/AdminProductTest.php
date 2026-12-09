<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_product(): void
    {
        $category = Category::factory()->create(['slug' => 'elektronik']);

        $response = $this->postJson('/api/admin/products', [
            'category_id' => $category->id,
            'name' => 'Monitor 27 Inci',
            'description' => 'Monitor IPS tajam untuk kerja.',
            'price' => 3200000,
            'image_url' => 'https://cdn.dummyjson.com/product-images/laptops/apple-macbook-pro-14-inch-space-grey/1.webp',
            'stock' => 4,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Monitor 27 Inci')
            ->assertJsonPath('data.price', 3200000)
            ->assertJsonPath('data.stock', 4)
            ->assertJsonPath('data.category.slug', 'elektronik');

        $this->assertDatabaseHas('products', [
            'name' => 'Monitor 27 Inci',
            'price' => 3200000,
            'stock' => 4,
        ]);
    }

    public function test_admin_create_product_validates_payload(): void
    {
        $this->postJson('/api/admin/products', [
            'category_id' => 99999,
            'name' => 'A',
            'description' => '',
            'price' => -500,
            'image_url' => 'not-a-url',
            'stock' => -1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'category_id',
                'name',
                'description',
                'price',
                'image_url',
                'stock',
            ]);
    }

    public function test_admin_can_update_product_and_gets_404_when_missing(): void
    {
        $category = Category::factory()->create();
        $newCategory = Category::factory()->create(['slug' => 'gaya-hidup']);
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->putJson('/api/admin/products/'.$product->id, [
            'category_id' => $newCategory->id,
            'name' => 'Produk Diperbarui',
            'description' => 'Deskripsi terbaru.',
            'price' => 450000,
            'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
            'stock' => 11,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Produk Diperbarui')
            ->assertJsonPath('data.price', 450000)
            ->assertJsonPath('data.stock', 11)
            ->assertJsonPath('data.category.slug', 'gaya-hidup');

        $this->putJson('/api/admin/products/999999', [
            'category_id' => $newCategory->id,
            'name' => 'Tidak Ada',
            'description' => 'Deskripsi.',
            'price' => 10000,
            'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
            'stock' => 1,
        ])->assertNotFound();
    }

    public function test_admin_can_delete_product_and_gets_404_when_missing(): void
    {
        $product = Product::factory()->create();

        $this->deleteJson('/api/admin/products/'.$product->id)
            ->assertOk()
            ->assertExactJson(['data' => ['deleted' => true]]);

        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        $this->deleteJson('/api/admin/products/999999')->assertNotFound();
    }
}
