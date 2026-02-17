# Module: Admin

Admin APIs with RBAC. All routes under `/api/v1/admin/*` require `auth:sanctum` and a permission (or `admin.any`).

- **Serviceability:** CRUD for city/pincode serviceability rules; list cities and pincodes.
- **Partners:** List pharmacies/labs; approve or suspend (PUT status).
- **Inventory:** CSV upload (pharmacy_id, product_id or sku, batch_no, expiry_date, qty, mrp, sale_price); update batch expiry/qty/mrp/sale_price.
- **Orders:** Cancel order; initiate refund (amount, reason); assign partner (sub_order_id + pharmacy_id or lab_id).
- **Coupons:** CRUD (code, type fixed/percent, value, min_order_amount, max_uses, starts_at, ends_at).
- **Audit:** List audit logs with filters (actor_type, actor_id, auditable_type, auditable_id, action, from, to).

See **docs/ADMIN_RBAC_MATRIX.md** for the role × permission matrix and API list.
