<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ListProductsRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function index(ListProductsRequest $request): AnonymousResourceCollection
    {
        $products = $this->productService->list(
            $request->searchTerm(),
            $request->categorySlug(),
        );

        return ProductResource::collection($products);
    }

    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('category'));
    }
}
