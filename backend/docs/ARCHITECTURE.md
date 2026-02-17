# Healthcare Marketplace — Laravel 12 Modular Architecture

**Principal engineer design.** Single-city first, multi-city ready.

---

## 1. Folder Structure

We use **Modules** as the primary boundary and **Domain/Shared** for cross-cutting concepts. Laravel `app/` stays the entry point; modules are self-contained.

```
app/
├── Domain/
│   └── Shared/                    # Cross-module value objects & contracts
│       ├── ValueObjects/          # CityId, Money, Address, etc.
│       ├── Events/                # Base domain event contract
│       └── Exceptions/            # Domain exceptions
│
├── Modules/
│   ├── Auth/                      # Users, roles, sessions, Sanctum
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Listeners/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Catalog/                   # Products, categories (city-aware)
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Cart/                      # Cart, cart items
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Orders/                    # Orders, order items, fulfillment
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Payments/                  # Razorpay, transactions, refunds
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Services/              # Razorpay client wrapper
│   │   └── Http/Controllers/Api/
│   │
│   ├── Prescription/              # Prescription uploads, validation, S3
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   ├── Services/              # S3 signed URL, storage
│   │   └── Http/Controllers/Api/
│   │
│   ├── Vendors/                   # Pharmacy (and future vendor types)
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Labs/                      # Labs, lab tests, bookings
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Support/                   # Tickets, replies
│   │   ├── Actions/
│   │   ├── Events/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Admin/                     # RBAC, admin APIs, aggregation
│   │   ├── Actions/
│   │   ├── Middleware/            # Role/permission checks
│   │   ├── Policies/
│   │   └── Http/Controllers/Api/
│   │
│   ├── Audit/                     # Audit logs (append-only, event-driven)
│   │   ├── Listeners/             # Subscribe to domain events
│   │   ├── Models/
│   │   └── Actions/
│   │
│   ├── Notifications/             # Templates, channels, send
│   │   ├── Channels/
│   │   ├── Events/                # Outbound notification events
│   │   ├── Listeners/
│   │   ├── Models/
│   │   └── Services/
│   │
│   └── Realtime/                  # Reverb broadcast config, presence
│       ├── Channels/              # Private/presence channel auth
│       └── Events/                # Broadcast event DTOs (re-export from modules)
│
├── Support/                       # App-level shared services
│   └── Services/
│       └── S3/                    # Private bucket + signed URL (used by Prescription)
│
├── Http/
├── Providers/
└── ...
```

**Conventions**

- **Actions**: single-responsibility use cases (e.g. `PlaceOrder`, `CreatePrescription`). Call models, dispatch events, no HTTP.
- **Models** live inside the module that **owns** the aggregate (see §2).
- **Events** are domain events; **Listeners** in the same or other modules (Audit, Notifications, Realtime) react.
- **Policies** gate access per module; Admin/RBAC uses roles and permissions that reference these policies.
- **API routes** are registered per module (e.g. `routes/modules/catalog.php`) and prefixed (e.g. `api/v1/catalog/*`).

---

## 2. Service Boundaries and Data Ownership

| Module      | Owns (data) | References (read/ID only) | Boundary rule |
|------------|--------------|----------------------------|---------------|
| **Auth**   | User, Role, Permission, Session, password_reset_tokens | — | Single source of identity. No PII in other modules beyond user_id. |
| **Catalog**| Product, Category, ProductCategory, ProductVendor (pivot), ProductCityAvailability | Vendor (id), City | City-scoped availability. Catalog never owns Vendor; Vendors owns pharmacy entity. |
| **Cart**   | Cart, CartItem | User, Product (id, price snapshot) | Ephemeral; TTL or cleanup job. No payment data. |
| **Orders** | Order, OrderItem, OrderStatusHistory, FulfillmentAssignment | User, Product, Vendor, Prescription (id), City | Order is source of truth for fulfillment and financial flow. Payments only reference Order. |
| **Payments**| Payment, Refund, PaymentMethod (tokenized) | Order, User | All money flow via Order. No direct user “balance”; Razorpay only. |
| **Prescription**| Prescription, PrescriptionFile (metadata only; file in S3) | User, Order (optional) | Medical files only here. Access via signed URLs; see §4. |
| **Vendors**| Vendor (Pharmacy), VendorCity, VendorUser | User (id for VendorUser) | Catalog/Orders reference Vendor by id. Multi-city via VendorCity. |
| **Labs**   | Lab, LabTest, LabBooking, LabResult | User, Order (optional for paid tests) | Separate from pharmacy flow; can integrate with Orders later. |
| **Support**| Ticket, TicketReply, TicketAttachment | User, Order (optional), Vendor (optional) | No ownership of Orders/Vendors; reference only. |
| **Admin**  | — (uses Role/Permission from Auth) | All modules (read/aggregate) | RBAC + dashboard; no new aggregates. |
| **Audit**  | AuditLog | — | Append-only. Listens to domain events; stores actor, resource, action, payload, timestamp. |
| **Notifications**| NotificationTemplate, NotificationLog | User (recipient) | Triggered by events; no ownership of business entities. |
| **Realtime**| — | — | Broadcasts only; subscribes to domain events and re-broadcasts to Reverb. |

**Multi-city readiness**

- **City** as a shared value object / table (e.g. `Domain\Shared` or a small `Geography` module): id, slug, name, timezone, active.
- **Catalog**: product availability per city (e.g. `ProductCityAvailability` or `city_id` on stock).
- **Vendors**: `VendorCity` (vendor operates in which cities); Orders and Cart scoped by city (e.g. `order.city_id`, `cart.city_id`).
- **Labs**: same idea (LabCity or city_id on Lab). Single-city = one city record; multi-city = add more without schema change.

---

## 3. Domain Events (Realtime + Notifications)

Events are the contract between modules. **Audit**, **Notifications**, and **Realtime** subscribe and react.

### 3.1 Auth

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| UserRegistered     | After user signup | Optional (welcome channel) | Email verification / welcome |
| PasswordResetRequested | Reset link requested | — | Email with link |
| PasswordReset      | Password changed | — | Email confirmation |
| Login              | Successful login (optional) | — | — |
| Logout             | Logout (optional) | — | — |

### 3.2 Catalog

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| ProductListed      | New product available | Admin / vendor channel | — |
| ProductUpdated     | Price/stock/name change | Catalog channel | — |
| ProductUnlisted    | Product disabled | Admin / vendor channel | — |

### 3.3 Cart

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| CartUpdated        | Item added/updated/removed | User private channel | — |
| CartAbandoned      | Cart not converted (scheduled job) | — | Email/SMS reminder |

### 3.4 Orders

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| OrderPlaced        | Order created and accepted | User + vendor channels | User + vendor |
| OrderConfirmed     | Vendor confirmed | User + vendor | User + vendor |
| OrderShipped       | Dispatched | User + vendor | User |
| OrderDelivered     | Marked delivered | User + vendor | User |
| OrderCancelled     | Cancelled (by user/vendor/system) | User + vendor | User + vendor |
| OrderDisputed      | Dispute opened | Support + vendor | Support + vendor |

### 3.5 Payments

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| PaymentInitiated   | Razorpay order created | User private | — |
| PaymentCompleted   | Success webhook | User + vendor | User + vendor |
| PaymentFailed      | Failed webhook | User private | User |
| RefundIssued       | Refund created | User + vendor | User |

### 3.6 Prescription

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| PrescriptionUploaded | File stored, metadata saved | User private | — |
| PrescriptionVerified | Approved by vendor/system | User + vendor | User + vendor |
| PrescriptionRejected | Rejected with reason | User + vendor | User |

### 3.7 Vendors

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| VendorRegistered   | New vendor signup | Admin channel | Admin |
| VendorApproved     | Admin approves | Vendor channel | Vendor |
| VendorSuspended    | Admin suspends | Vendor channel | Vendor |

### 3.8 Labs

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| LabBookingCreated  | Booking confirmed | User + lab | User + lab |
| LabSampleCollected | Sample taken | User + lab | User |
| LabResultReady     | Result available | User + lab | User |

### 3.9 Support

| Event              | When | Realtime | Notifications |
|--------------------|------|----------|----------------|
| TicketCreated      | New ticket | User + support channel | User + support |
| TicketReplied      | New reply | User + support | User / agent |
| TicketClosed       | Ticket closed | User + support | User |

**Realtime channels (Reverb)**

- User-private: `App.Models.User.{id}` for order/payment/prescription updates.
- Vendor-private: `vendor.{id}` for orders, prescriptions, payments.
- Support: `support.tickets`, `support.ticket.{id}` (agents only).
- Admin: `admin` (RBAC-gated) for vendor/lab approvals, disputes.
- Optional: `city.{id}.catalog` for catalog updates per city.

---

## 4. Security Model: Medical Files (S3 Private + Signed URLs)

### 4.1 Principles

- **No public read** on prescription (or any medical) files.
- **Storage**: private S3 bucket; access only via short-lived **signed URLs** issued by the API after authorization.
- **All access** is logged in Audit (who, when, which resource).

### 4.2 Storage layout

- **Bucket**: single private bucket (e.g. `healthapp-prescriptions-{env}`).
- **Key pattern**: `prescriptions/{user_id}/{order_id|optional}/{uuid}.{ext}`  
  - No predictable IDs; use UUID for file key.
- **Encryption**: S3 SSE-S3 or SSE-KMS at rest.
- **Versioning**: optional; enable if you need to retain previous uploads.

### 4.3 IAM and app credentials

- App uses an IAM user/role with minimal rights on this bucket only:
  - `s3:GetObject`, `s3:PutObject`, `s3:DeleteObject` (if needed) for prefix `prescriptions/*`.
  - No `s3:ListBucket` on production if not required; list via DB (PrescriptionFile) only.
- **No** prescription object URLs in API responses; only identifiers (e.g. `prescription_file_id`) and an endpoint to **request access**.

### 4.4 Access control (who gets a signed URL)

- **Order owner (user)**: can request signed URL for prescriptions linked to their order (`Order.prescription_id` or Prescription → Order).
- **Vendor (pharmacy)**: only for prescriptions linked to an order assigned to that vendor (FulfillmentAssignment or Order.vendor_id).
- **Support**: only when the ticket is linked to the same order/prescription and agent has a “view prescription” permission (RBAC).
- **Admin**: role-based (e.g. “view any prescription”) with audit log.

Policy checks live in **Prescription** module (Policy or Action); S3 signed URL generation in **Support/S3** service used by Prescription.

### 4.5 Signed URL lifecycle

- **TTL**: 15 minutes (configurable); do not extend via refresh; require a new request.
- **Flow**: client calls `GET /api/v1/prescriptions/{id}/access` (or similar) → backend checks policy → if allowed, generate signed URL → log in Audit → return `{ "url": "...", "expires_at": "..." }`.
- **Audit**: event e.g. `PrescriptionAccessGranted` (user_id, prescription_file_id, role, expires_at); Audit listener writes to AuditLog.

### 4.6 Upload flow

- Client uploads to API (multipart); API validates type/size, stores in S3 with the key pattern above, saves PrescriptionFile metadata (user_id, order_id, s3_key, mime_type, size) in DB.
- No client-side direct S3 upload for prescriptions (so backend enforces key and metadata).

---

## 5. Implementation Notes

- **Module discovery**: `config/modules.php` lists enabled modules; `ModulesServiceProvider` loads each module’s `App\Modules\{Name}\Providers\{Name}ServiceProvider`. Each provider in `boot()`: `Gate::policy()`, `loadMigrationsFrom(module Database/Migrations)`, `loadRoutesFrom(module Routes/api.php)`. **Reference**: Auth module is fully implemented; see `app/Modules/Auth/README.md`.
- **Event discovery**: use Laravel’s event discovery or explicit registration in `EventServiceProvider` (or per-module providers) so Audit/Notifications/Realtime listeners are registered.
- **Reverb**: broadcast domain events via `ShouldBroadcast` or a dedicated BroadcastEvent that wraps the domain event; authorize private/presence channels in `Realtime` module.
- **RBAC**: store permissions as strings (e.g. `orders.view`, `prescription.access`); Admin module middleware checks permission; policies in each module enforce resource-level rules.
- **Idempotency**: for Payments (Razorpay webhooks), use idempotency keys or `payment_id` to avoid duplicate handling.

This document is the single source of truth for module boundaries, event contracts, and medical-file security; implement to this design and update the doc when extending (e.g. new city or new vendor type).
