<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Data\CategoryPayload;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawName = $this->input('name');
        $rawSlug = $this->input('slug');

        $name = is_string($rawName) ? trim($rawName) : '';
        $slugSource = is_string($rawSlug) && trim($rawSlug) !== '' ? trim($rawSlug) : $name;

        $this->merge([
            'name' => $name,
            'slug' => Str::slug($slugSource),
        ]);
    }

    public function rules(): array
    {
        $routeCategory = $this->route('category');
        $ignoreId = $routeCategory instanceof Category ? $routeCategory->id : null;

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($ignoreId),
            ],
        ];
    }

    public function payload(): CategoryPayload
    {
        return new CategoryPayload(
            name: trim($this->string('name')->toString()),
            slug: trim($this->string('slug')->toString()),
        );
    }
}
