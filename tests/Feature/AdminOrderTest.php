<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_orders_list_returns_orders_newest_first_with_items(): void
    {
        $older = Order::factory()->create(['created_at' => now()->subHour()]);
        OrderItem::factory()->create(['order_id' => $older->id]);

        $newer = Order::factory()->create(['created_at' => now()]);
        OrderItem::factory()->count(2)->create(['order_id' => $newer->id]);

        $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonCount(2, 'data.0.items')
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_admin_orders_list_returns_empty_array_when_none_exist(): void
    {
        $this->getJson('/api/admin/orders')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_admin_order_detail_returns_order_and_404_when_missing(): void
    {
        $order = Order::factory()->create(['customer_name' => 'Dewi Lestari']);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_name' => 'Lampu Meja',
        ]);

        $this->getJson('/api/admin/orders/'.$order->id)
            ->assertOk()
            ->assertJsonPath('data.id', $order->id)
            ->assertJsonPath('data.customer_name', 'Dewi Lestari')
            ->assertJsonPath('data.items.0.product_name', 'Lampu Meja');

        $this->getJson('/api/admin/orders/999999')
            ->assertNotFound()
            ->assertJsonStructure(['message']);
    }
}
