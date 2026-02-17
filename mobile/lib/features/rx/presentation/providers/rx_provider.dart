import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../../../core/upload/upload_service.dart';
import '../../data/models/prescription_model.dart';

final prescriptionsListProvider = FutureProvider<List<PrescriptionModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/prescriptions');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => PrescriptionModel.fromJson(e as Map<String, dynamic>)).toList();
});

final prescriptionDetailProvider = FutureProvider.family<PrescriptionModel?, String>((ref, id) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/prescriptions/$id');
  if (response.data == null) return null;
  return PrescriptionModel.fromJson(response.data as Map<String, dynamic>);
});
