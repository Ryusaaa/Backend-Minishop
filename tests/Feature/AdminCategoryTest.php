<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_with_auto_or_custom_slug(): void
    {
        $this->postJson('/api/admin/categories', [
            'name' => 'Aksesori Meja',
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Aksesori Meja')
            ->assertJsonPath('data.slug', 'aksesori-meja')
            ->assertJsonPath('data.products_count', 0);

        $this->postJson('/api/admin/categories', [
            'name' => 'Audio Studio',
            'slug' => 'audio-pro',
        ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'audio-pro');
    }

    public function test_admin_category_validates_duplicate_slug_and_short_name(): void
    {
        Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $this->postJson('/api/admin/categories', [
            'name' => 'A',
            'slug' => 'elektronik',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'slug']);
    }

    public function test_admin_can_update_category_and_gets_404_when_missing(): void
    {
        $category = Category::factory()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $this->putJson('/api/admin/categories/'.$category->id, [
            'name' => 'Elektronik Rumah',
            'slug' => 'elektronik',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Elektronik Rumah')
            ->assertJsonPath('data.slug', 'elektronik');

        $this->putJson('/api/admin/categories/999999', [
            'name' => 'Tidak Ada',
        ])->assertNotFound();
    }

    public function test_admin_can_delete_empty_category_and_cannot_delete_category_with_products(): void
    {
        $emptyCategory = Category::factory()->create();
        $usedCategory = Category::factory()->create();
        Product::factory()->create(['category_id' => $usedCategory->id]);

        $this->deleteJson('/api/admin/categories/'.$usedCategory->id)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);

        $this->deleteJson('/api/admin/categories/'.$emptyCategory->id)
            ->assertOk()
            ->assertExactJson(['data' => ['deleted' => true]]);

        $this->assertDatabaseMissing('categories', ['id' => $emptyCategory->id]);
        $this->deleteJson('/api/admin/categories/999999')->assertNotFound();
    }
}
