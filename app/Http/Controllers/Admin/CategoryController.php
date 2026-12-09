<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categoryService) {}

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->payload());

        return (new CategoryResource($category))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(SaveCategoryRequest $request, Category $category): CategoryResource
    {
        $updated = $this->categoryService->update($category, $request->payload());

        return new CategoryResource($updated);
    }

    public function destroy(Category $category): JsonResponse
    {
        $this->categoryService->delete($category);

        return response()->json([
            'data' => [
                'deleted' => true,
            ],
        ]);
    }
}
