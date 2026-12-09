<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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
}
