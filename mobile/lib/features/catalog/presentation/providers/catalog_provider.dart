import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../data/models/product_model.dart';

final catalogSearchQueryProvider = StateProvider<String>((ref) => '');

final productListProvider = FutureProvider<List<ProductModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final query = ref.watch(catalogSearchQueryProvider);
  final response = await dio.get<Map<String, dynamic>>(
    '/api/products',
    queryParameters: query.isEmpty ? null : {'q': query},
  );
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  final list = data['data'] as List;
  return list.map((e) => ProductModel.fromJson(e as Map<String, dynamic>)).toList();
});

final productDetailProvider = FutureProvider.family<ProductModel?, String>((ref, id) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/products/$id');
  if (response.data == null) return null;
  return ProductModel.fromJson(response.data as Map<String, dynamic>);
});

final substitutesListProvider = FutureProvider.family<List<ProductModel>, String>((ref, productId) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/products/$productId/substitutes');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  final list = data['data'] as List;
  return list.map((e) => ProductModel.fromJson(e as Map<String, dynamic>)).toList();
});
