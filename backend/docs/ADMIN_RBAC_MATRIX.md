# Admin RBAC Role Matrix

Admin APIs are under `GET/POST/PUT/DELETE /api/v1/admin/*`. All require `auth:sanctum` and `ensure.access.token`. Each route also requires at least one of the permissions listed.

## Permissions (slugs)

| Slug | Description |
|------|-------------|
| `admin.serviceability` | Manage city/pincode serviceability rules |
| `admin.pharmacies` | Approve/suspend pharmacies |
| `admin.labs` | Approve/suspend labs |
| `admin.inventory` | Inventory CSV upload and batch/expiry updates |
| `admin.orders` | Order cancel, refund, assign partner |
| `admin.coupons` | Coupon CRUD |
| `admin.audit` | View audit logs |
| `admin.any` | Super-admin: implies all of the above |

## Role × Permission Matrix

| Permission / Role | admin | support |
|-------------------|-------|---------|
| admin.serviceability | ✓ | — |
| admin.pharmacies | ✓ | — |
| admin.labs | ✓ | — |
| admin.inventory | ✓ | — |
| admin.orders | ✓ | ✓ |
| admin.coupons | ✓ | — |
| admin.audit | ✓ | ✓ |
| admin.any | ✓ | — |

- **admin**: Full admin access (all permissions). Assign role slug `admin` to users via `role_user`; seed permissions via `AdminRolePermissionSeeder`.
- **support**: Orders (cancel, refund, assign partner) and audit log viewer only.

## API Summary

| Area | Method | Path | Permission |
|------|--------|------|------------|
| Serviceability | GET | /api/v1/admin/serviceability | admin.serviceability |
| | POST | /api/v1/admin/serviceability | admin.serviceability |
| | PUT | /api/v1/admin/serviceability/{id} | admin.serviceability |
| | DELETE | /api/v1/admin/serviceability/{id} | admin.serviceability |
| | GET | /api/v1/admin/serviceability/cities | admin.serviceability |
| | GET | /api/v1/admin/serviceability/pincodes | admin.serviceability |
| Pharmacies | GET | /api/v1/admin/pharmacies | admin.pharmacies |
| | PUT | /api/v1/admin/pharmacies/{id}/status | admin.pharmacies |
| Labs | GET | /api/v1/admin/labs | admin.labs |
| | PUT | /api/v1/admin/labs/{id}/status | admin.labs |
| Inventory | POST | /api/v1/admin/inventory/upload | admin.inventory |
| | PUT | /api/v1/admin/inventory/batches/{id} | admin.inventory |
| Orders | POST | /api/v1/admin/orders/{id}/cancel | admin.orders |
| | POST | /api/v1/admin/orders/{id}/refund | admin.orders |
| | POST | /api/v1/admin/orders/{orderId}/assign-partner | admin.orders |
| Coupons | GET/POST/PUT/DELETE | /api/v1/admin/coupons, /api/v1/admin/coupons/{id} | admin.coupons |
| Audit | GET | /api/v1/admin/audit-logs | admin.audit |

## Seeding

Run after Auth migrations and RolePermissionSeeder:

```bash
php artisan db:seed --class=App\\Modules\\Admin\\Database\\Seeders\\AdminRolePermissionSeeder
```

Assign admin role to a user (e.g. via tinker or a user management API):

```php
$user = User::find(1);
$admin = Role::where('slug', 'admin')->first();
$user->roles()->syncWithoutDetaching([$admin->id]);
```
