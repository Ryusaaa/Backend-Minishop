<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\ProductPayload;
use Illuminate\Foundation\Http\FormRequest;

final class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0'],
            'image_url' => ['required', 'url', 'max:2048'],
            'stock' => ['required', 'integer', 'min:0'],
        ];
    }

    public function payload(): ProductPayload
    {
        return new ProductPayload(
            categoryId: $this->integer('category_id'),
            name: trim($this->string('name')->toString()),
            description: trim($this->string('description')->toString()),
            price: $this->integer('price'),
            imageUrl: trim($this->string('image_url')->toString()),
            stock: $this->integer('stock'),
        );
    }
}
