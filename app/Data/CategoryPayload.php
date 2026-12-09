<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CategoryPayload
{
    public function __construct(
        public string $name,
        public string $slug,
    ) {}
}
