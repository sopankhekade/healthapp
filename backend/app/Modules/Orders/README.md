# Module: Orders

**Owns:** Order, SubOrder, OrderItem, OrderStatusHistory, InventoryReservation.

**State machine:** `OrderState` (DRAFT → PAYMENT_PENDING → PAID → RX_* / CONFIRMED → PACKING → DISPATCHED → OUT_FOR_DELIVERY → DELIVERED; CANCELLED, FAILED, REFUND_*). Every transition is validated and written to `order_status_history`.

- **Routing:** `OrderRoutingInterface` implemented by `SinglePharmacyOrderRouting` (single city: one pharmacy by stock/pincode). Multi-vendor: implement interface per city/rules.
- **Inventory:** Reserve on checkout; commit on CONFIRMED (vendor accept); release on CANCELLED/FAILED via `InventoryReservationService`.
- **APIs:** `GET /api/v1/orders` (list), `GET /api/v1/orders/{id|order_number}` (tracking), `POST /api/v1/orders/{id}/transition` (to_status, notes). Transition to CONFIRMED commits reservations; to CANCELLED/FAILED releases.

See `docs/ARCHITECTURE.md` §2 and §3.
