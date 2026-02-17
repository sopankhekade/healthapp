# Module: Cart

**Owns:** Cart, CartItem. **References:** User, Product, pharmacy_inventory_batch (for price/stock).

- **APIs:** `GET /api/v1/cart`, `POST /api/v1/cart/items`, `PUT /api/v1/cart/items/{id}`, `DELETE /api/v1/cart/items/{id}`, `POST /api/v1/cart/checkout` (body: `address_id`).
- **Checkout:** Calls `PlaceOrderService` (Orders module): routing → create order + sub_orders + items → reserve inventory → transition to PAYMENT_PENDING. Cart is not cleared after checkout.

See `docs/ARCHITECTURE.md` §2 and §3.
