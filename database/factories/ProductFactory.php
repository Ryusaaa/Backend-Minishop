<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

final class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'name' => ucwords(fake()->words(3, true)),
            'description' => fake()->sentence(12),
            'price' => fake()->numberBetween(50, 1500) * 1000,
            'image_url' => 'https://cdn.dummyjson.com/product-images/home-decoration/table-lamp/1.webp',
            'stock' => fake()->numberBetween(5, 50),
        ];
    }
}
