<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\ProductPayload;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ProductService
{
    public function escapeLikePattern(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    public function list(?string $search, ?string $categorySlug): Collection
    {
        $query = Product::query()->with('category');

        $trimmedSearch = $search !== null ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $escaped = $this->escapeLikePattern($trimmedSearch);
            $query->where('name', 'ilike', '%'.$escaped.'%');
        }

        $trimmedCategory = $categorySlug !== null ? trim($categorySlug) : '';
        if ($trimmedCategory !== '') {
            $query->whereHas('category', function (Builder $categoryQuery) use ($trimmedCategory): void {
                $categoryQuery->where('slug', $trimmedCategory);
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->get();
    }

    public function create(ProductPayload $payload): Product
    {
        $product = Product::query()->create([
            'category_id' => $payload->categoryId,
            'name' => $payload->name,
            'description' => $payload->description,
            'price' => $payload->price,
            'image_url' => $payload->imageUrl,
            'stock' => $payload->stock,
        ]);

        return $product->load('category');
    }

    public function update(Product $product, ProductPayload $payload): Product
    {
        $product->update([
            'category_id' => $payload->categoryId,
            'name' => $payload->name,
            'description' => $payload->description,
            'price' => $payload->price,
            'image_url' => $payload->imageUrl,
            'stock' => $payload->stock,
        ]);

        return $product->load('category');
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function storeImage(UploadedFile $file): string
    {
        $path = Storage::disk('public')->putFile('products', $file);

        if ($path === false) {
            throw new RuntimeException('Failed to store uploaded image.');
        }

        return url(Storage::url($path));
    }
}
