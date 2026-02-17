import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../data/models/order_model.dart';

final ordersListProvider = FutureProvider<List<OrderModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/orders');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => OrderModel.fromJson(e as Map<String, dynamic>)).toList();
});

final orderDetailProvider = FutureProvider.family<OrderModel?, String>((ref, id) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/orders/$id');
  if (response.data == null) return null;
  return OrderModel.fromJson(response.data as Map<String, dynamic>);
});
