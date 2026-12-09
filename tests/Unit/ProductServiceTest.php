<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductService;
use PHPUnit\Framework\TestCase;

final class ProductServiceTest extends TestCase
{
    public function test_escape_like_pattern_escapes_wildcards_and_backslashes(): void
    {
        $service = new ProductService;

        $this->assertSame('100\% cotton\_shirt\\\\test', $service->escapeLikePattern('100% cotton_shirt\test'));
    }
}
