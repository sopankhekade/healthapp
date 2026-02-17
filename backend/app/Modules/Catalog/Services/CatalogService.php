<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\CatalogSearchInterface;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class CatalogService
{
    public function __construct(
        private CatalogSearchInterface $search
    ) {}

    public function getCategoryTree(): array
    {
        $key = config('catalog.cache.prefix') . 'categories:tree';
        $ttl = config('catalog.cache.ttl_seconds', 300);

        if (! config('catalog.cache.enabled', true)) {
            return $this->buildCategoryTree();
        }

        return Cache::remember($key, $ttl, fn () => $this->buildCategoryTree());
    }

    public function listProducts(array $filters, int $perPage, int $page): LengthAwarePaginator
    {
        $q = $filters['q'] ?? '';
        unset($filters['q']);
        ksort($filters);
        $cacheKey = config('catalog.cache.prefix') . 'products:list:' . md5($q . json_encode($filters) . $perPage . $page);
        $ttl = config('catalog.cache.ttl_seconds', 300);

        if (config('catalog.cache.enabled', true)) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                return $cached;
            }
        }

        $result = $this->search->search($q, $filters, $perPage, $page);

        if (config('catalog.cache.enabled', true)) {
            Cache::put($cacheKey, $result, $ttl);
        }

        return $result;
    }

    public function getProductBySlugOrId(string|int $slugOrId): ?Product
    {
        $key = config('catalog.cache.prefix') . 'product:detail:' . (is_numeric($slugOrId) ? $slugOrId : 'slug:' . $slugOrId);
        $ttl = config('catalog.cache.ttl_seconds', 300);

        if (config('catalog.cache.enabled', true)) {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        }

        $product = is_numeric($slugOrId)
            ? Product::query()->with(['category', 'brand', 'salt', 'images'])->active()->find($slugOrId)
            : Product::query()->with(['category', 'brand', 'salt', 'images'])->active()->where('slug', $slugOrId)->first();

        if ($product && config('catalog.cache.enabled', true)) {
            Cache::put($key, $product, $ttl);
        }

        return $product;
    }

    /**
     * Salt-based substitutes: other active products with the same salt_id, excluding current product.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    public function getSaltSubstitutes(Product $product, int $limit = 10)
    {
        if (! $product->salt_id) {
            return collect();
        }

        $key = config('catalog.cache.prefix') . 'product:substitutes:' . $product->id;
        $ttl = config('catalog.cache.ttl_seconds', 300);

        if (config('catalog.cache.enabled', true)) {
            $cached = Cache::get($key);
            if ($cached !== null) {
                return $cached;
            }
        }

        $substitutes = Product::query()
            ->with(['category:id,name,slug', 'brand:id,name,slug'])
            ->active()
            ->where('salt_id', $product->salt_id)
            ->where('id', '!=', $product->id)
            ->limit($limit)
            ->get();

        if (config('catalog.cache.enabled', true)) {
            Cache::put($key, $substitutes, $ttl);
        }

        return $substitutes;
    }

    public function forgetProductCache(int $productId, ?string $slug = null): void
    {
        Cache::forget(config('catalog.cache.prefix') . 'product:detail:' . $productId);
        if ($slug) {
            Cache::forget(config('catalog.cache.prefix') . 'product:detail:slug:' . $slug);
        }
        Cache::forget(config('catalog.cache.prefix') . 'product:substitutes:' . $productId);
    }

    private function buildCategoryTree(): array
    {
        $all = Category::query()->active()->orderBy('sort_order')->orderBy('name')->get();
        $byParent = $all->groupBy('parent_id');

        $build = function (?int $parentId) use (&$build, $byParent): array {
            $children = $byParent->get($parentId, collect());
            return $children->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'sort_order' => $c->sort_order,
                'children' => $build($c->id),
            ])->values()->all();
        };

        return $build(null);
    }
}
