import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../data/models/address_model.dart';
import '../../data/repositories/payment_repository.dart';

final paymentRepositoryProvider = Provider<PaymentRepository>((ref) {
  return PaymentRepository(ref.watch(dioClientProvider).dio);
});

class CartItem {
  CartItem({required this.productId, required this.name, this.imageUrl, required this.price, this.quantity = 1});
  final int productId;
  final String name;
  final String? imageUrl;
  final double price;
  int quantity;
}

final cartItemsProvider = StateProvider<List<CartItem>>((ref) => []);

final cartTotalProvider = Provider<double>((ref) {
  final items = ref.watch(cartItemsProvider);
  return items.fold(0.0, (sum, e) => sum + e.price * e.quantity);
});

final addressesProvider = FutureProvider<List<AddressModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/addresses');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => AddressModel.fromJson(e as Map<String, dynamic>)).toList();
});

final selectedAddressIdProvider = StateProvider<int?>((ref) => null);
