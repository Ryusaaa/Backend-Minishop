<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (! $this->resource instanceof OrderItem) {
            throw new LogicException('Expected OrderItem instance.');
        }

        return [
            'id' => $this->resource->id,
            'order_id' => $this->resource->order_id,
            'product_id' => $this->resource->product_id,
            'product_name' => $this->resource->product_name,
            'unit_price' => $this->resource->unit_price,
            'quantity' => $this->resource->quantity,
            'subtotal' => $this->resource->subtotal,
        ];
    }
}
