<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\CheckoutItemData;
use App\Data\CheckoutPayload;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class OrderService
{
    private const ORDER_NUMBER_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const ORDER_NUMBER_SUFFIX_LENGTH = 6;

    public function list(): Collection
    {
        return Order::query()
            ->with('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    public function calculateSubtotal(int $unitPrice, int $quantity): int
    {
        if ($unitPrice < 0) {
            throw new InvalidArgumentException('Unit price cannot be negative.');
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        return $unitPrice * $quantity;
    }

    public function calculateTotal(array $subtotals): int
    {
        $total = 0;

        foreach ($subtotals as $subtotal) {
            if (! is_int($subtotal)) {
                throw new InvalidArgumentException('Subtotal must be an integer.');
            }
            $total += $subtotal;
        }

        return $total;
    }

    public function calculateRemainingStock(int $currentStock, int $quantity): int
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        if ($quantity > $currentStock) {
            throw new InvalidArgumentException('Quantity exceeds available stock.');
        }

        return $currentStock - $quantity;
    }

    public function formatOrderNumber(CarbonInterface $date, string $suffix): string
    {
        return sprintf('ORD-%s-%s', $date->format('Ymd'), strtoupper($suffix));
    }

    public function generateUniqueOrderNumber(?CarbonInterface $date = null): string
    {
        $targetDate = $date ?? now();

        do {
            $suffix = $this->randomSuffix();
            $candidate = $this->formatOrderNumber($targetDate, $suffix);
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }

    public function checkout(CheckoutPayload $payload): Order
    {
        $items = [];
        foreach ($payload->items as $item) {
            if ($item instanceof CheckoutItemData) {
                $items[] = $item;
            }
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'items' => ['Minimal satu item produk diperlukan.'],
            ]);
        }

        return DB::transaction(function () use ($payload, $items): Order {
            $productIds = array_map(
                fn (CheckoutItemData $item): int => $item->productId,
                $items,
            );
            sort($productIds);
            $uniqueProductIds = array_values(array_unique($productIds));

            $lockedProducts = Product::query()
                ->whereIn('id', $uniqueProductIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $errors = [];
            $preparedLines = [];
            $subtotals = [];

            foreach ($items as $item) {
                $product = $lockedProducts->get($item->productId);

                if (! $product instanceof Product) {
                    $errors['items.'.$item->inputIndex.'.product_id'][] = 'Produk tidak ditemukan.';

                    continue;
                }

                if ($product->stock <= 0) {
                    $errors['items.'.$item->inputIndex.'.quantity'][] = sprintf(
                        'Stok %s habis.',
                        $product->name,
                    );

                    continue;
                }

                if ($item->quantity > $product->stock) {
                    $errors['items.'.$item->inputIndex.'.quantity'][] = sprintf(
                        'Stok %s tidak mencukupi (tersisa %d).',
                        $product->name,
                        $product->stock,
                    );

                    continue;
                }

                $subtotal = $this->calculateSubtotal($product->price, $item->quantity);
                $subtotals[] = $subtotal;
                $preparedLines[] = [
                    'product' => $product,
                    'quantity' => $item->quantity,
                    'subtotal' => $subtotal,
                ];
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $order = Order::query()->create([
                'order_number' => $this->generateUniqueOrderNumber(),
                'customer_name' => $payload->customerName,
                'customer_email' => $payload->customerEmail,
                'total' => $this->calculateTotal($subtotals),
                'status' => OrderStatus::Completed,
            ]);

            foreach ($preparedLines as $line) {
                $product = $line['product'];
                $quantity = $line['quantity'];
                $subtotal = $line['subtotal'];

                $remainingStock = $this->calculateRemainingStock($product->stock, $quantity);
                $product->stock = max(0, $remainingStock);
                $product->save();

                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ]);
            }

            return $order->load('items');
        });
    }

    private function randomSuffix(): string
    {
        $alphabetLength = strlen(self::ORDER_NUMBER_ALPHABET);
        $suffix = '';

        for ($i = 0; $i < self::ORDER_NUMBER_SUFFIX_LENGTH; $i++) {
            $suffix .= self::ORDER_NUMBER_ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $suffix;
    }
}
