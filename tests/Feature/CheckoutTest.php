<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_succeeds_reduces_stock_snapshots_items_and_ignores_client_prices(): void
    {
        $first = Product::factory()->create([
            'name' => 'Headphone Studio',
            'price' => 500000,
            'stock' => 10,
        ]);
        $second = Product::factory()->create([
            'name' => 'Lampu Meja',
            'price' => 200000,
            'stock' => 4,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi Santoso',
            'customer_email' => 'budi@example.com',
            'total' => 1,
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2, 'price' => 1, 'unit_price' => 1],
                ['product_id' => $second->id, 'quantity' => 4, 'price' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.customer_name', 'Budi Santoso')
            ->assertJsonPath('data.customer_email', 'budi@example.com')
            ->assertJsonPath('data.total', 1800000)
            ->assertJsonPath('data.status', OrderStatus::Completed->value)
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.unit_price', 500000)
            ->assertJsonPath('data.items.0.subtotal', 1000000)
            ->assertJsonPath('data.items.1.unit_price', 200000)
            ->assertJsonPath('data.items.1.subtotal', 800000);

        $orderNumber = $response->json('data.order_number');
        $this->assertIsString($orderNumber);
        $this->assertMatchesRegularExpression('/^ORD-\d{8}-[A-Z0-9]{6}$/', $orderNumber);

        $this->assertSame(8, $first->fresh()?->stock);
        $this->assertSame(0, $second->fresh()?->stock);
    }

    public function test_checkout_rejects_insufficient_stock_and_rolls_back_all_items(): void
    {
        $first = Product::factory()->create(['name' => 'Produk A', 'stock' => 5, 'price' => 100000]);
        $second = Product::factory()->create(['name' => 'Produk B', 'stock' => 1, 'price' => 150000]);

        $this->postJson('/api/orders', [
            'customer_name' => 'Siti Aminah',
            'customer_email' => 'siti@example.com',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 3],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.1.quantity']);

        $this->assertSame(5, $first->fresh()?->stock);
        $this->assertSame(1, $second->fresh()?->stock);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_checkout_rejects_zero_stock_product(): void
    {
        $product = Product::factory()->create(['name' => 'Produk Habis', 'stock' => 0]);

        $this->postJson('/api/orders', [
            'customer_name' => 'Andi',
            'customer_email' => 'andi@example.com',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_consecutive_checkouts_deplete_stock_and_reject_subsequent_order(): void
    {
        $product = Product::factory()->create(['stock' => 3, 'price' => 50000]);

        $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Pertama',
            'customer_email' => 'satu@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Kedua',
            'customer_email' => 'dua@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->assertSame(0, $product->fresh()?->stock);

        $this->postJson('/api/orders', [
            'customer_name' => 'Pembeli Ketiga',
            'customer_email' => 'tiga@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity']);

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_checkout_validates_empty_items_duplicate_products_invalid_quantities_and_email(): void
    {
        $product = Product::factory()->create(['stock' => 10]);

        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'bukan-email',
            'items' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_email', 'items']);

        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_email' => 'budi@example.com',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
                ['product_id' => $product->id, 'quantity' => -2],
                ['product_id' => 999999, 'quantity' => 1],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'items.0.product_id',
                'items.0.quantity',
                'items.1.product_id',
                'items.1.quantity',
                'items.2.product_id',
            ]);
    }

    public function test_deleting_product_preserves_existing_order_snapshot(): void
    {
        $product = Product::factory()->create([
            'name' => 'Cangkir Keramik',
            'price' => 95000,
            'stock' => 5,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Rina',
            'customer_email' => 'rina@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $orderId = $response->json('data.id');

        $this->deleteJson('/api/admin/products/'.$product->id)->assertOk();

        $order = Order::query()->with('items')->findOrFail($orderId);
        $this->assertCount(1, $order->items);
        $this->assertNull($order->items[0]->product_id);
        $this->assertSame('Cangkir Keramik', $order->items[0]->product_name);
        $this->assertSame(95000, $order->items[0]->unit_price);
        $this->assertSame(190000, $order->items[0]->subtotal);
    }
}
