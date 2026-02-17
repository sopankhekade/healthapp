import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/models/location_model.dart';
import '../../../../core/storage/local_storage.dart';
import '../../../../core/providers/core_providers.dart';

const _keyLocationCity = 'location_city';
const _keyLocationPincode = 'location_pincode';
const _defaultCity = 'Mumbai';
const _defaultPincode = '400001';

final locationNotifierProvider =
    StateNotifierProvider<LocationNotifier, LocationModel>((ref) {
  final storage = ref.watch(localStorageProvider);
  return LocationNotifier(storage);
});

class LocationNotifier extends StateNotifier<LocationModel> {
  LocationNotifier(this._storage)
      : super(const LocationModel(city: _defaultCity, pincode: _defaultPincode)) {
    _load();
  }

  final LocalStorage _storage;

  Future<void> _load() async {
    try {
      final city = await _storage.getString(_keyLocationCity);
      final pincode = await _storage.getString(_keyLocationPincode);
      if (city != null && pincode != null) {
        state = LocationModel(city: city, pincode: pincode);
      }
    } catch (_) {}
  }

  Future<void> setLocation(LocationModel loc) async {
    await _storage.setString(_keyLocationCity, loc.city);
    await _storage.setString(_keyLocationPincode, loc.pincode);
    state = loc;
  }
}
