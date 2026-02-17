# HealthApp Mobile

Flutter app (Android + iOS) with **clean architecture** and feature-first structure.

## Structure

- **`lib/core/`** – theme, router, Dio client + interceptors, local/secure storage, push (FCM), Reverb WebSocket client, upload service, Riverpod providers
- **`lib/features/`** – feature-first:
  - **auth** – login, splash, auth state (Riverpod)
  - **home** – dashboard with navigation to all features
  - **catalog** – products (shell)
  - **cart** – cart & checkout (shell)
  - **orders** – order list & details (shell)
  - **rx** – prescriptions, image/PDF upload (shell)
  - **labs** – lab tests & results (shell)
  - **profile** – settings, logout (shell)
  - **support** – chat/tickets (shell)

Each feature can use `data/` (datasources, models, repo impl), `domain/` (entities, repo interfaces), `presentation/` (pages, widgets, Riverpod providers).

## Stack

- **State:** Riverpod
- **Networking:** Dio + interceptors (auth, logging, error)
- **Local storage:** Hive (+ SharedPreferences-style API via `LocalStorage`), `flutter_secure_storage` for tokens
- **Push:** Firebase Cloud Messaging (`firebase_messaging`) – init via `PushService.init()` when config is in place
- **Realtime:** WebSocket client for Laravel Reverb in `core/realtime/`
- **Upload:** Image picker + file picker (PDF), multipart upload via `UploadService`
- **Navigation:** go_router
- **Theming:** `AppTheme` light/dark in `core/theme/`

## Local setup

**Requirements:** Flutter stable (3.22+), Dart 3.2+

```bash
cd mobile
flutter pub get
flutter run
```

### API / WebSocket URLs

- **API:** `lib/core/constants/app_constants.dart` – `API_BASE_URL` (default `http://localhost:8000`)
- **Reverb:** `WS_BASE_URL` (default `ws://localhost:8080`)
- Override at run: `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000`

### Firebase (optional)

For push notifications, add `google-services.json` (Android) and `GoogleService-Info.plist` (iOS), then call `PushService.init(...)` from `main.dart` after `WidgetsFlutterBinding.ensureInitialized()`.

### Android / iOS

- Android: min SDK 21, target 34
- iOS: `cd ios && pod install`
