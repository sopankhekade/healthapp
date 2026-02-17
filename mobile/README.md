# HealthApp Mobile

Flutter app (Android + iOS) using **clean architecture**.

## Structure

- `lib/core/` – DI, network client, errors, constants
- `lib/features/<feature>/` – per-feature:
  - `data/` – datasources, models, repository implementations
  - `domain/` – entities, repository interfaces, use cases
  - `presentation/` – BLoC, pages, widgets

## Local setup

**Requirements:** Flutter stable (3.22+), Dart 3.2+

```bash
# From repo root
cd mobile

# If android/ or ios/ are missing or broken, regenerate platform files (keeps lib/ and pubspec):
flutter create .

# Install dependencies
flutter pub get

# Run on connected device or simulator
flutter run
```

### Android

- Android Studio or VS Code with Flutter
- SDK 21+ (min), 34 (target)

### iOS

- Xcode (macOS only)
- CocoaPods: `cd ios && pod install`

### API base URL

Set backend URL for release/debug:

- **Debug:** Edit `lib/core/network/api_client.dart` or use env:
  `flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000` (Android emulator)
  `flutter run --dart-define=API_BASE_URL=http://localhost:8000` (iOS sim)
