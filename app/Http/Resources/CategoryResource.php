<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (! $this->resource instanceof Category) {
            throw new LogicException('Expected Category instance.');
        }

        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'slug' => $this->resource->slug,
            'products_count' => $this->whenCounted('products'),
        ];
    }
}
