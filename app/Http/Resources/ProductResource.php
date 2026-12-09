<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (! $this->resource instanceof Product) {
            throw new LogicException('Expected Product instance.');
        }

        return [
            'id' => $this->resource->id,
            'category_id' => $this->resource->category_id,
            'category' => $this->whenLoaded(
                'category',
                fn (): CategoryResource => new CategoryResource($this->resource->category),
            ),
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            'price' => $this->resource->price,
            'image_url' => $this->resource->image_url,
            'stock' => $this->resource->stock,
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
