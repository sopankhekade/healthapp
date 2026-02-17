<?php

namespace App\Modules\Catalog\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Catalog search contract. Implement with Postgres (ILIKE/full-text) now;
 * swap to OpenSearch/Elasticsearch later without changing callers.
 */
interface CatalogSearchInterface
{
    /**
     * @param  array{ q?: string, brand_id?: int[], category_id?: int[], price_min?: float, price_max?: float, prescription_required?: bool, in_stock?: bool }  $filters
     * @return LengthAwarePaginator<array<string, mixed>>
     */
    public function search(string $q, array $filters, int $perPage, int $page): LengthAwarePaginator;
}
