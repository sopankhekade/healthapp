<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Modules\Catalog\Http\Requests\ProductIndexRequest;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ProductController extends Controller
{
    public function __construct(
        private CatalogService $catalog
    ) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);

        $paginator = $this->catalog->listProducts($filters, $perPage, $page);

        return response()->json([
            'data' => collect($paginator->items())->map(fn ($p) => $this->formatProductListItem($p))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function show(string $slugOrId): JsonResponse
    {
        $product = $this->catalog->getProductBySlugOrId($slugOrId);

        if (! $product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        return response()->json([
            'data' => $this->formatProductDetail($product),
        ]);
    }

    public function substitutes(string $slugOrId): JsonResponse
    {
        $product = $this->catalog->getProductBySlugOrId($slugOrId);

        if (! $product) {
            return response()->json(['message' => 'Product not found'], 404);
        }

        $substitutes = $this->catalog->getSaltSubstitutes($product, 10);

        return response()->json([
            'data' => $substitutes->map(fn (Product $p) => $this->formatProductListItem($p)),
        ]);
    }

    private function formatProductDetail(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'description' => $product->description,
            'form' => $product->form,
            'pack_size' => $product->pack_size,
            'prescription_required' => $product->prescription_required,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
                'slug' => $product->category->slug,
            ] : null,
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
            ] : null,
            'salt' => $product->salt ? [
                'id' => $product->salt->id,
                'name' => $product->salt->name,
                'slug' => $product->salt->slug,
            ] : null,
            'images' => $product->images->map(fn ($img) => [
                's3_key' => $img->s3_key,
                'is_primary' => $img->is_primary,
                'sort_order' => $img->sort_order,
            ])->values()->all(),
        ];
    }

    /**
     * @param  Product|array  $product
     */
    private function formatProductListItem(Product|array $product): array
    {
        $get = fn ($key, $default = null) => $product instanceof Product ? $product->{$key} : ($product[$key] ?? $default);
        $rel = fn ($key) => $product instanceof Product ? $product->{$key} : ($product[$key] ?? null);

        $category = $rel('category');
        $brand = $rel('brand');
        $salt = $rel('salt');

        return [
            'id' => $get('id'),
            'name' => $get('name'),
            'slug' => $get('slug'),
            'sku' => $get('sku'),
            'form' => $get('form'),
            'pack_size' => $get('pack_size'),
            'prescription_required' => $get('prescription_required'),
            'category' => $category ? [
                'id' => is_array($category) ? $category['id'] : $category->id,
                'name' => is_array($category) ? $category['name'] : $category->name,
                'slug' => is_array($category) ? $category['slug'] : $category->slug,
            ] : null,
            'brand' => $brand ? [
                'id' => is_array($brand) ? $brand['id'] : $brand->id,
                'name' => is_array($brand) ? $brand['name'] : $brand->name,
                'slug' => is_array($brand) ? $brand['slug'] : $brand->slug,
            ] : null,
            'salt' => $salt ? [
                'id' => is_array($salt) ? $salt['id'] : $salt->id,
                'name' => is_array($salt) ? $salt['name'] : $salt->name,
                'slug' => is_array($salt) ? $salt['slug'] : $salt->slug,
            ] : null,
        ];
    }
}
