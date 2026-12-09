<?php

declare(strict_types=1);

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): JsonResponse {
    return response()->json([
        'data' => [
            'name' => 'MiniShop API',
            'status' => 'ok',
        ],
    ]);
});
