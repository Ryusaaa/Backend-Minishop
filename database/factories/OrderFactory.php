<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

final class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => sprintf('ORD-%s-%06d', now()->format('Ymd'), fake()->unique()->numberBetween(1, 999999)),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'total' => fake()->numberBetween(100, 2000) * 1000,
            'status' => OrderStatus::Completed,
        ];
    }
}
