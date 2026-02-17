import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../data/models/prescription_model.dart';
import '../providers/rx_provider.dart';

class RxPage extends ConsumerWidget {
  const RxPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(prescriptionsListProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Prescriptions'),
        actions: [
          IconButton(
            icon: const Icon(Icons.upload_file),
            onPressed: () => context.push(AppRouter.uploadPrescription),
          ),
        ],
      ),
      body: async.when(
        data: (list) => list.isEmpty
            ? Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.medication, size: 64, color: AppColors.onSurfaceVariant),
                    const SizedBox(height: 16),
                    const Text('No prescriptions yet'),
                    const SizedBox(height: 24),
                    FilledButton.icon(
                      onPressed: () => context.push(AppRouter.uploadPrescription),
                      icon: const Icon(Icons.upload),
                      label: const Text('Upload prescription'),
                    ),
                  ],
                ),
              )
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                itemBuilder: (_, i) {
                  final rx = list[i];
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: const Icon(Icons.description),
                      title: Text('Rx #${rx.id}'),
                      subtitle: Text(rx.statusLabel ?? rx.status),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => context.push('/rx/${rx.id}/status'),
                    ),
                  );
                },
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push(AppRouter.uploadPrescription),
        icon: const Icon(Icons.upload),
        label: const Text('Upload'),
      ),
    );
  }
}
