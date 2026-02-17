<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class CategoryController extends Controller
{
    public function __construct(
        private CatalogService $catalog
    ) {}

    public function tree(): JsonResponse
    {
        return response()->json([
            'data' => $this->catalog->getCategoryTree(),
        ]);
    }
}
