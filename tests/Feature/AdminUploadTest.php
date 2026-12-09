<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class AdminUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_product_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('lamp.png', 400, 500);

        $response = $this->postJson('/api/admin/uploads/image', [
            'image' => $file,
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['url']]);

        $url = $response->json('data.url');
        $this->assertIsString($url);
        $this->assertStringContainsString('/storage/products/', $url);

        $storedFiles = Storage::disk('public')->files('products');
        $this->assertCount(1, $storedFiles);
    }

    public function test_admin_upload_validates_missing_or_non_image_file(): void
    {
        Storage::fake('public');

        $this->postJson('/api/admin/uploads/image', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $pdf = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->postJson('/api/admin/uploads/image', [
            'image' => $pdf,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }
}
