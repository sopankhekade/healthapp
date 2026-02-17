import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../data/models/lab_models.dart';

final labTestsProvider = FutureProvider<List<LabTestModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/lab-tests');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => LabTestModel.fromJson(e as Map<String, dynamic>)).toList();
});

final labPackagesProvider = FutureProvider<List<LabPackageModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/lab-packages');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => LabPackageModel.fromJson(e as Map<String, dynamic>)).toList();
});

final labSlotsProvider = FutureProvider<List<LabSlotModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/lab-slots');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => LabSlotModel.fromJson(e as Map<String, dynamic>)).toList();
});

final labReportsProvider = FutureProvider<List<LabReportModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/lab-reports');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => LabReportModel.fromJson(e as Map<String, dynamic>)).toList();
});

final reportSignedUrlProvider = FutureProvider.family<String?, String>((ref, reportId) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/lab-reports/$reportId/signed-url');
  return response.data?['url'] as String?;
});
