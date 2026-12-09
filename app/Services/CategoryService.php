<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

final class CategoryService
{
    public function list(): Collection
    {
        return Category::query()->orderBy('name')->get();
    }
}
