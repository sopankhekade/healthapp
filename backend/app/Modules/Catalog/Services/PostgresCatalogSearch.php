<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Contracts\CatalogSearchInterface;
use App\Modules\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PostgresCatalogSearch implements CatalogSearchInterface
{
    public function search(string $q, array $filters, int $perPage, int $page): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['category:id,name,slug', 'brand:id,name,slug', 'salt:id,name,slug'])
            ->active();

        if ($q !== '') {
            $this->applySearch($query, $q);
        }

        $this->applyFilters($query, $filters);

        $query->orderBy('products.name');

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    private function applySearch($query, string $q): void
    {
        $term = trim($q);
        if ($term === '') {
            return;
        }

        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $term) . '%';

        $query->where(function ($q) use ($like, $term) {
            $q->where('products.name', 'ilike', $like)
                ->orWhere('products.description', 'ilike', $like)
                ->orWhere('products.sku', 'ilike', $like);

            if (strlen($term) >= 2 && \Illuminate\Support\Facades\DB::getDriverName() === 'pgsql') {
                $q->orWhereRaw(
                    "to_tsvector('english', coalesce(products.name,'') || ' ' || coalesce(products.description,'')) @@ plainto_tsquery('english', ?)",
                    [$term]
                );
            }
        });
    }

    private function applyFilters($query, array $filters): void
    {
        if (! empty($filters['brand_id'])) {
            $ids = is_array($filters['brand_id']) ? $filters['brand_id'] : [$filters['brand_id']];
            $query->whereIn('products.brand_id', array_filter($ids));
        }

        if (! empty($filters['category_id'])) {
            $ids = is_array($filters['category_id']) ? $filters['category_id'] : [$filters['category_id']];
            $query->whereIn('products.category_id', array_filter($ids));
        }

        if (isset($filters['prescription_required']) && $filters['prescription_required'] !== '') {
            $query->where('products.prescription_required', (bool) $filters['prescription_required']);
        }

        if (! empty($filters['in_stock'])) {
            $query->inStock();
        }

        $priceMin = isset($filters['price_min']) && $filters['price_min'] !== '' ? (float) $filters['price_min'] : null;
        $priceMax = isset($filters['price_max']) && $filters['price_max'] !== '' ? (float) $filters['price_max'] : null;
        if ($priceMin !== null || $priceMax !== null) {
            $query->whereExists(function ($q) use ($priceMin, $priceMax) {
                $q->selectRaw(1)
                    ->from('pharmacy_inventory_batches as pib')
                    ->whereColumn('pib.product_id', 'products.id')
                    ->where('pib.expiry_date', '>', now())
                    ->where('pib.qty', '>', 0)
                    ->whereNull('pib.deleted_at');
                if ($priceMin !== null) {
                    $q->where('pib.sale_price', '>=', $priceMin);
                }
                if ($priceMax !== null) {
                    $q->where('pib.sale_price', '<=', $priceMax);
                }
            });
        }
    }
}
