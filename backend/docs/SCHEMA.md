# Postgres schema reference

Multi-city ready, single city enabled. All migrations in `database/migrations/` (root) and Auth module migrations in `app/Modules/Auth/Database/Migrations/`.

## Core

| Table | Key columns | Indexes / constraints |
|-------|-------------|------------------------|
| users | id, name, email, password | (Auth module migration) |
| user_profiles | user_id (FK), phone, date_of_birth | UNIQUE(user_id), soft deletes |
| addresses | user_id, city_id, pincode_id, line1, is_default | INDEX(user_id, is_default), soft deletes |
| family_members | user_id, address_id, name, relationship | INDEX(user_id), soft deletes |
| cities | id, name, slug, state_code, timezone, is_active | UNIQUE(slug), INDEX(is_active) |
| pincodes | city_id, pincode, area, is_active | UNIQUE(city_id, pincode), INDEX(pincode) |
| serviceability_rules | city_id, pincode_id nullable, rule_type, config | INDEX(city_id, rule_type), INDEX(pincode_id, rule_type) |

## RBAC + staff (roles/permissions/role_user/permission_role in Auth module)

| Table | Key columns | Indexes / constraints |
|-------|-------------|------------------------|
| staff_users | user_id, pharmacy_id nullable, lab_id nullable, status | UNIQUE(user_id, pharmacy_id, lab_id) |
| staff_roles | staff_user_id, role_id | PK(staff_user_id, role_id) |
| audit_logs | user_id, actor_type, actor_id, action, auditable_type, auditable_id, old_values, new_values | INDEX(auditable_type, auditable_id), INDEX(created_at) |

## Partners

| Table | Key columns |
|-------|-------------|
| pharmacies | city_id, name, slug, license_number, status, approved_at | UNIQUE(slug), soft deletes |
| pharmacy_kyc_docs | pharmacy_id, doc_type, s3_key, status |
| pharmacy_coverage_pincodes | pharmacy_id, pincode_id | UNIQUE(pharmacy_id, pincode_id) |
| pharmacy_sla | pharmacy_id, fulfillment_hours, min_order_amount | UNIQUE(pharmacy_id) |
| labs | city_id, name, slug, status | UNIQUE(slug), soft deletes |
| lab_kyc_docs | lab_id, doc_type, s3_key, status |
| lab_coverage_pincodes | lab_id, pincode_id | UNIQUE(lab_id, pincode_id) |
| lab_sla | lab_id, report_tat_hours | UNIQUE(lab_id) |

## Catalog

| Table | Key columns |
|-------|-------------|
| categories | parent_id nullable, name, slug, sort_order | UNIQUE(slug), soft deletes |
| brands | name, slug | UNIQUE(slug), soft deletes |
| salts | name, slug | UNIQUE(slug), soft deletes |
| products | category_id, brand_id, salt_id, name, slug, prescription_required | UNIQUE(slug), soft deletes |
| product_images | product_id, s3_key, sort_order, is_primary |
| pharmacy_inventory_batches | pharmacy_id, product_id, batch_no, expiry_date, qty, mrp, sale_price | UNIQUE(pharmacy_id, product_id, batch_no), soft deletes |

## Cart + Orders

| Table | Key columns |
|-------|-------------|
| carts | user_id, city_id nullable, pincode_id nullable | UNIQUE(user_id) |
| cart_items | cart_id, product_id, pharmacy_inventory_batch_id, pharmacy_id, qty, price | UNIQUE(cart_id, product_id, pharmacy_id) |
| orders | order_number, user_id, address_id, city_id, status, total_amount | UNIQUE(order_number) |
| sub_orders | order_id, partner_type, pharmacy_id, lab_id, sub_order_number, status | UNIQUE(sub_order_number) |
| order_items | sub_order_id, product_id, item_type, item_id, name, qty, unit_price |
| order_status_history | order_id, sub_order_id, from_status, to_status |
| order_events_outbox | order_id, event_type, payload, sent_at |

## Prescription

| Table | Key columns |
|-------|-------------|
| prescriptions | user_id, order_id nullable, s3_key, status |
| rx_review_requests | prescription_id, pharmacy_id, sub_order_id, status |
| rx_review_actions | rx_review_request_id, user_id, action, notes |

## Labs

| Table | Key columns |
|-------|-------------|
| lab_tests | lab_id, name, code, price, tat_hours |
| lab_packages | lab_id, name, price |
| lab_package_lab_test | lab_package_id, lab_test_id |
| lab_slots | lab_id, date, start_time, end_time, capacity, booked |
| lab_bookings | user_id, lab_id, lab_slot_id, order_id, sub_order_id, booking_number, status |
| phlebo_assignments | lab_booking_id, staff_user_id, status |
| lab_reports | lab_booking_id, lab_test_id nullable, s3_key |

## Payments

| Table | Key columns |
|-------|-------------|
| payments | order_id, razorpay_order_id, payment_id, signature, status, amount | UNIQUE(razorpay_order_id), UNIQUE(payment_id) |
| refunds | payment_id, order_id, razorpay_refund_id, amount, status | UNIQUE(razorpay_refund_id) |
| ledger_entries | reference_type, reference_id, party_type, party_id, entry_type, amount |

## Support

| Table | Key columns |
|-------|-------------|
| tickets | user_id, order_id nullable, ticket_number, subject, status, assigned_to | UNIQUE(ticket_number) |
| ticket_messages | ticket_id, user_id, body, is_internal |
| ticket_status_history | ticket_id, from_status, to_status, changed_by |

## Seeders

Run in order (via `php artisan db:seed`):

1. `RolePermissionSeeder` (Auth module)
2. `CitySeeder` – single city (Mumbai)
3. `PincodeSeeder` – 5 pincodes
4. `ServiceabilityRuleSeeder` – delivery rule
5. `DemoCatalogSeeder` – 1 category, 1 brand, 1 product
6. `DemoPharmacySeeder` – 1 pharmacy, coverage, SLA, 1 inventory batch
7. `DemoLabSeeder` – 1 lab, coverage, SLA, 1 lab test
