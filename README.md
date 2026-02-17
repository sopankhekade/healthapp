# HealthApp Monorepo

Monorepo containing the **Laravel 12 API** (backend) and **Flutter** mobile app (Android + iOS) with clean architecture.

## Structure

```
HealthApp-Laravel/
├── backend/          # Laravel 12 API (PHP 8.3+, Postgres, Redis, S3)
├── mobile/           # Flutter app (clean architecture)
└── README.md         # This file
```

---

## Backend (Laravel 12 API)

**Stack:** PHP 8.3+, PostgreSQL, Redis, AWS S3 (optional).

### Prerequisites

- PHP 8.3+
- Composer
- PostgreSQL
- Redis
- (Optional) AWS CLI / S3 bucket for file storage

### Local setup

```bash
cd backend

# Install dependencies
composer install

# Environment
cp .env.example .env
php artisan key:generate

# Configure .env: set DB_* (Postgres), REDIS_*, and optionally AWS_* for S3
# Example:
#   DB_CONNECTION=pgsql
#   DB_HOST=127.0.0.1
#   DB_PORT=5432
#   DB_DATABASE=healthapp
#   DB_USERNAME=postgres
#   DB_PASSWORD=yourpassword
#   REDIS_HOST=127.0.0.1
#   REDIS_PORT=6379

# Create DB (e.g. in psql: CREATE DATABASE healthapp;)
# Run migrations
php artisan migrate

# (Optional) Start queue worker in another terminal
php artisan queue:work

# Serve API
php artisan serve
# API: http://localhost:8000
# Health: http://localhost:8000/up
# API routes: http://localhost:8000/api/health, /api/user (auth)
```

### Docker (Laravel Sail)

```bash
cd backend
composer require laravel/sail --dev
php artisan sail:install
# Choose pgsql, redis, then start:
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
# API: http://localhost (or per .env APP_URL)
```

### S3

- Set `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET` in `.env`.
- Set `FILESYSTEM_DISK=s3` when you want to use S3 for storage.
- For local dev you can keep `FILESYSTEM_DISK=local`.

---

## Mobile (Flutter)

**Stack:** Flutter stable, clean architecture (data / domain / presentation), BLoC, GetIt, Dio.

### Prerequisites

- Flutter stable (3.22+)
- Android Studio / Xcode (for Android/iOS)
- Backend running (e.g. `http://localhost:8000` or device-specific URL)

### Local setup

```bash
cd mobile

# Dependencies
flutter pub get

# Run (attach device or start emulator first)
flutter run
```

- **Android emulator:** use base URL `http://10.0.2.2:8000` so the emulator can reach host `localhost`.
- **iOS simulator:** `http://localhost:8000` is fine.
- **Physical device:** use your machine’s LAN IP (e.g. `http://192.168.1.x:8000`) and ensure firewall allows it.

See `mobile/README.md` for feature structure and build options.

---

## Quick start (full stack)

1. **Backend**
   ```bash
   cd backend && composer install && cp .env.example .env && php artisan key:generate
   # Edit .env (Postgres, Redis), create DB, then:
   php artisan migrate && php artisan serve
   ```

2. **Mobile**
   ```bash
   cd mobile && flutter pub get && flutter run
   ```

3. Point the app at your API (see Mobile section above).
