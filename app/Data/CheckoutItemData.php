<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CheckoutItemData
{
    public function __construct(
        public int $inputIndex,
        public int $productId,
        public int $quantity,
    ) {}
}
