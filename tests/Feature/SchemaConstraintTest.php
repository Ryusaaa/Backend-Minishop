<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class SchemaConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_creates_expected_data_and_is_idempotent(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseCount('products', 10);
        $this->assertTrue(Product::query()->where('stock', 0)->exists());
        $this->assertTrue(Product::query()->where('stock', '>', 0)->where('stock', '<=', 3)->exists());
    }

    public function test_model_relationships_and_casts_work(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $order = Order::factory()->create(['status' => OrderStatus::Completed]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
        ]);

        $this->assertTrue($category->products->contains($product));
        $this->assertSame($category->id, $product->category?->id);
        $this->assertTrue($product->orderItems->contains($item));
        $this->assertTrue($order->items->contains($item));
        $this->assertSame($order->id, $item->order?->id);
        $this->assertSame($product->id, $item->product?->id);
        $this->assertSame(OrderStatus::Completed, $order->status);
    }

    public function test_check_constraint_rejects_negative_product_stock(): void
    {
        $category = Category::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('products')->insert([
            'category_id' => $category->id,
            'name' => 'Invalid Stock Product',
            'description' => 'Test',
            'price' => 10000,
            'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
            'stock' => -1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_rejects_negative_product_price(): void
    {
        $category = Category::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('products')->insert([
            'category_id' => $category->id,
            'name' => 'Invalid Price Product',
            'description' => 'Test',
            'price' => -100,
            'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
            'stock' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_check_constraint_rejects_zero_order_item_quantity(): void
    {
        $product = Product::factory()->create();
        $order = Order::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('order_items')->insert([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 0,
            'subtotal' => 0,
        ]);
    }
}
