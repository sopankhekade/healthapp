import 'package:hive_flutter/hive_flutter.dart';

import 'local_storage.dart';

/// Hive-based implementation of [LocalStorage] using a single box.
class HiveStorage implements LocalStorage {
  HiveStorage({this.boxName = 'healthapp_local'});

  final String boxName;
  Box<dynamic>? _box;

  @override
  Future<void> init() async {
    await Hive.initFlutter();
    _box = await Hive.openBox<dynamic>(boxName);
  }

  Box<dynamic> get _b {
    final b = _box;
    if (b == null) throw StateError('HiveStorage not initialized. Call init() first.');
    return b;
  }

  @override
  Future<String?> getString(String key) async => _b.get(key) as String?;

  @override
  Future<void> setString(String key, String value) async => await _b.put(key, value);

  @override
  Future<int?> getInt(String key) async => _b.get(key) as int?;

  @override
  Future<void> setInt(String key, int value) async => await _b.put(key, value);

  @override
  Future<bool?> getBool(String key) async => _b.get(key) as bool?;

  @override
  Future<void> setBool(String key, bool value) async => await _b.put(key, value);

  @override
  Future<void> remove(String key) async => await _b.delete(key);

  @override
  Future<void> clear() async => await _b.clear();
}
