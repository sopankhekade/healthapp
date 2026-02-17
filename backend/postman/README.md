# Postman collection – HealthApp Auth API

Import `HealthApp-Auth-API.postman_collection.json` into Postman.

## Variables

- **base_url**: `http://localhost:8000/api/v1` (or your API URL)
- **phone**: Phone number for OTP (e.g. `9876543210`)
- **access_token** / **refresh_token**: Set automatically by "Verify OTP & Login" and "Refresh Token" request tests

## Flow

1. **Send OTP** → use `phone` variable (rate limited: 3 per 15 min per phone).
2. In local env, OTP is written to Laravel log (`storage/logs/laravel.log`). Copy the 6-digit OTP.
3. **Verify OTP & Login** → body: `{"phone": "{{phone}}", "otp": "123456"}` (replace with actual OTP). This sets `access_token` and `refresh_token` in collection variables.
4. **Me** → uses `Authorization: Bearer {{access_token}}`.
5. **Refresh Token** → when access expires, send `refresh_token` to get new access + refresh tokens.
6. **Admin / Staff / Vendor** → same Bearer token; 403 if role doesn’t match.

## RBAC

- **admin**: user must have role with slug `admin` (assign via `role_user` + `roles`).
- **staff**: user must have a row in `staff_users` with `status = active`.
- **vendor**: user must have `staff_users` with `pharmacy_id` or `lab_id` set.

## Audit

All API requests are logged to `audit_logs`: `user_id` or `actor_type`/`actor_id` (staff/vendor), route, sanitized payload, response status. Sensitive keys (password, otp, refresh_token, token) are replaced with `***`.
