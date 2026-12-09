<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListProductsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function searchTerm(): ?string
    {
        $value = $this->validated('search');

        return is_string($value) ? $value : null;
    }

    public function categorySlug(): ?string
    {
        $value = $this->validated('category');

        return is_string($value) ? $value : null;
    }
}
