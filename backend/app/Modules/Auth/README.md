# Module: Auth

**Owns:** User, Role, Permission, Session, password_reset_tokens.

**Boundary:** Single source of identity. No PII stored in other modules beyond `user_id`.

## Implemented

- **Models:** `User`, `Role`, `Permission` (with role_user, permission_role).
- **Actions:** `RegisterUser`, `Login`.
- **Events:** `UserRegistered` (extends `DomainEvent`).
- **Policies:** `UserPolicy` (view, update).
- **API:** `POST /api/v1/auth/register`, `POST /api/v1/auth/login`, `POST /api/v1/auth/logout`, `GET /api/v1/users/me`.
- **Migrations:** in `Database/Migrations/`. Loaded by module provider.
- **Seeder:** `RolePermissionSeeder` (admin, customer roles + permissions). Run: `php artisan db:seed --class=App\\Modules\\Auth\\Database\\Seeders\\RolePermissionSeeder`.

## To add

- ForgotPassword, ResetPassword, AssignRole.
- Events: PasswordResetRequested, PasswordReset, Login, Logout.

See `docs/ARCHITECTURE.md` §2 and §3.
