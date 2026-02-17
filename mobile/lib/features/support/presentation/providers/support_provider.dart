import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../../core/providers/core_providers.dart';
import '../../data/models/support_models.dart';

final ticketsListProvider = FutureProvider<List<TicketModel>>((ref) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/support/tickets');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => TicketModel.fromJson(e as Map<String, dynamic>)).toList();
});

final chatMessagesProvider = FutureProvider.family<List<ChatMessageModel>, String>((ref, ticketId) async {
  final dio = ref.watch(dioClientProvider).dio;
  final response = await dio.get<Map<String, dynamic>>('/api/support/tickets/$ticketId/messages');
  final data = response.data;
  if (data == null || data['data'] == null) return [];
  return (data['data'] as List).map((e) => ChatMessageModel.fromJson(e as Map<String, dynamic>)).toList();
});
