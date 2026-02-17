import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Secure storage for tokens and sensitive data (Android KeyStore / iOS Keychain).
class SecureStorage {
  SecureStorage({AndroidOptions? androidOptions, IOSOptions? iosOptions})
      : _storage = FlutterSecureStorage(
          aOptions: androidOptions ??
              const AndroidOptions(
                encryptedSharedPreferences: true,
              ),
          iOptions: iosOptions,
        );

  final FlutterSecureStorage _storage;

  static const String keyAccessToken = 'access_token';
  static const String keyRefreshToken = 'refresh_token';

  Future<String?> getAccessToken() => _storage.read(key: keyAccessToken);
  Future<void> setAccessToken(String value) => _storage.write(key: keyAccessToken, value: value);
  Future<void> deleteAccessToken() => _storage.delete(key: keyAccessToken);

  Future<String?> getRefreshToken() => _storage.read(key: keyRefreshToken);
  Future<void> setRefreshToken(String value) => _storage.write(key: keyRefreshToken, value: value);
  Future<void> deleteRefreshToken() => _storage.delete(key: keyRefreshToken);

  Future<void> clearAll() async {
    await _storage.delete(key: keyAccessToken);
    await _storage.delete(key: keyRefreshToken);
  }
}
