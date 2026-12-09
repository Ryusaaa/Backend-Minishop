<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Data\CheckoutItemData;
use App\Data\CheckoutPayload;
use Illuminate\Foundation\Http\FormRequest;

final class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'customer_email' => ['required', 'string', 'email:rfc', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function payload(): CheckoutPayload
    {
        $rawItems = $this->input('items', []);
        $items = [];

        if (is_array($rawItems)) {
            foreach (array_values($rawItems) as $index => $rawItem) {
                if (! is_array($rawItem)) {
                    continue;
                }

                $productId = filter_var($rawItem['product_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawItem['quantity'] ?? null, FILTER_VALIDATE_INT);

                if ($productId === false || $quantity === false) {
                    continue;
                }

                $items[] = new CheckoutItemData(
                    inputIndex: $index,
                    productId: $productId,
                    quantity: $quantity,
                );
            }
        }

        return new CheckoutPayload(
            customerName: trim($this->string('customer_name')->toString()),
            customerEmail: trim($this->string('customer_email')->toString()),
            items: $items,
        );
    }
}
