<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CheckoutPayload
{
    public function __construct(
        public string $customerName,
        public string $customerEmail,
        public array $items,
    ) {}
}
