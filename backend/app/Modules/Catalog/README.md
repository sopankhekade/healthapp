# Module: Catalog

**Owns:** Product, Category, Brand, Salt, ProductImage (read of pharmacy_inventory_batches for in_stock/price).

- **APIs:** `GET /api/v1/catalog/categories/tree`, `GET /api/v1/catalog/products` (filters, search, pagination), `GET /api/v1/catalog/products/{id|slug}`, `GET /api/v1/catalog/products/{id|slug}/substitutes`.
- **Filters:** brand_id[], category_id[], price_min, price_max, prescription_required, in_stock. Search: `q` (Postgres ILIKE + full-text; interface ready for OpenSearch).
- **Caching:** Redis (categories tree, product detail, substitutes, product list by filter hash). TTL and prefix in `config/catalog.php`.
- **Search:** `CatalogSearchInterface` implemented by `PostgresCatalogSearch`; swap to OpenSearch by binding a new implementation and setting `config/catalog.search.driver`.

See `docs/ARCHITECTURE.md` §2 and §3.
