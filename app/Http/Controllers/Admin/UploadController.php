<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UploadImageRequest;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class UploadController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function store(UploadImageRequest $request): JsonResponse
    {
        $url = $this->productService->storeImage($request->imageFile());

        return response()->json([
            'data' => [
                'url' => $url,
            ],
        ], Response::HTTP_CREATED);
    }
}
