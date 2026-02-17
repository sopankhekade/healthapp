import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_colors.dart';
import '../providers/rx_provider.dart';

class RxStatusPage extends ConsumerWidget {
  const RxStatusPage({super.key, required this.rxId});

  final String rxId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(prescriptionDetailProvider(rxId));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Prescription status'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: async.when(
        data: (rx) {
          if (rx == null) return const Center(child: Text('Not found'));
          return SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text('Status', style: Theme.of(context).textTheme.titleMedium),
                            const Spacer(),
                            Chip(label: Text(rx.statusLabel ?? rx.status)),
                          ],
                        ),
                        if (rx.uploadedAt != null) ...[
                          const SizedBox(height: 8),
                          Text('Uploaded: ${rx.uploadedAt}', style: Theme.of(context).textTheme.bodySmall),
                        ],
                        if (rx.processedAt != null) ...[
                          const SizedBox(height: 4),
                          Text('Processed: ${rx.processedAt}', style: Theme.of(context).textTheme.bodySmall),
                        ],
                        if (rx.notes != null && rx.notes!.isNotEmpty) ...[
                          const SizedBox(height: 12),
                          Text(rx.notes!, style: Theme.of(context).textTheme.bodyMedium),
                        ],
                      ],
                    ),
                  ),
                ),
                if (rx.imageUrl != null) ...[
                  const SizedBox(height: 16),
                  Text('Prescription', style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: 8),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Image.network(rx.imageUrl!, width: double.infinity, fit: BoxFit.contain),
                  ),
                ],
              ],
            ),
          );
        },
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
    );
  }
}
