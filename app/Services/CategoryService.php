<?php

declare(strict_types=1);

namespace App\Services;

use App\Data\CategoryPayload;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

final class CategoryService
{
    public function list(): Collection
    {
        return Category::query()->withCount('products')->orderBy('name')->get();
    }

    public function create(CategoryPayload $payload): Category
    {
        $category = Category::query()->create([
            'name' => $payload->name,
            'slug' => $payload->slug,
        ]);

        return $category->loadCount('products');
    }

    public function update(Category $category, CategoryPayload $payload): Category
    {
        $category->update([
            'name' => $payload->name,
            'slug' => $payload->slug,
        ]);

        return $category->loadCount('products');
    }

    public function delete(Category $category): void
    {
        if ($category->products()->exists()) {
            throw ValidationException::withMessages([
                'category' => ['Kategori tidak dapat dihapus karena masih digunakan oleh produk.'],
            ]);
        }

        $category->delete();
    }
}
