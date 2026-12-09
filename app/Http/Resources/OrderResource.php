<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if (! $this->resource instanceof Order) {
            throw new LogicException('Expected Order instance.');
        }

        return [
            'id' => $this->resource->id,
            'order_number' => $this->resource->order_number,
            'customer_name' => $this->resource->customer_name,
            'customer_email' => $this->resource->customer_email,
            'total' => $this->resource->total,
            'status' => $this->resource->status->value,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->resource->created_at?->toIso8601String(),
            'updated_at' => $this->resource->updated_at?->toIso8601String(),
        ];
    }
}
