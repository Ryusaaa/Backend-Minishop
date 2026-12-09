<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\OrderService;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OrderServiceTest extends TestCase
{
    public function test_calculate_subtotal_and_total(): void
    {
        $service = new OrderService;

        $first = $service->calculateSubtotal(150000, 2);
        $second = $service->calculateSubtotal(75000, 3);

        $this->assertSame(300000, $first);
        $this->assertSame(225000, $second);
        $this->assertSame(525000, $service->calculateTotal([$first, $second]));
    }

    public function test_calculate_subtotal_rejects_negative_price_and_non_positive_quantity(): void
    {
        $service = new OrderService;

        $this->expectException(InvalidArgumentException::class);
        $service->calculateSubtotal(-1, 1);
    }

    public function test_calculate_subtotal_rejects_zero_quantity(): void
    {
        $service = new OrderService;

        $this->expectException(InvalidArgumentException::class);
        $service->calculateSubtotal(10000, 0);
    }

    public function test_calculate_remaining_stock_succeeds_and_rejects_invalid_quantities(): void
    {
        $service = new OrderService;

        $this->assertSame(0, $service->calculateRemainingStock(5, 5));
        $this->assertSame(3, $service->calculateRemainingStock(5, 2));

        $this->expectException(InvalidArgumentException::class);
        $service->calculateRemainingStock(5, 6);
    }

    public function test_calculate_remaining_stock_rejects_zero_quantity(): void
    {
        $service = new OrderService;

        $this->expectException(InvalidArgumentException::class);
        $service->calculateRemainingStock(5, 0);
    }

    public function test_format_order_number_follows_expected_pattern(): void
    {
        $service = new OrderService;
        $date = CarbonImmutable::parse('2026-12-09');

        $this->assertSame('ORD-20261209-AB12CD', $service->formatOrderNumber($date, 'ab12cd'));
    }
}
