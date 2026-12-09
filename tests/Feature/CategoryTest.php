<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_endpoint_returns_categories_ordered_by_name(): void
    {
        Category::factory()->create(['name' => 'Rumah & Dapur', 'slug' => 'rumah-dapur']);
        Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'elektronik')
            ->assertJsonPath('data.1.slug', 'rumah-dapur');
    }

    public function test_categories_endpoint_returns_empty_list_when_none_exist(): void
    {
        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }
}
