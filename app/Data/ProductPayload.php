<?php

declare(strict_types=1);

namespace App\Data;

final readonly class ProductPayload
{
    public function __construct(
        public int $categoryId,
        public string $name,
        public string $description,
        public int $price,
        public string $imageUrl,
        public int $stock,
    ) {}
}
