import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../data/models/lab_models.dart';
import '../providers/labs_provider.dart';

class LabReportsPage extends ConsumerWidget {
  const LabReportsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(labReportsProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('My reports'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: async.when(
        data: (list) => list.isEmpty
            ? const Center(child: Text('No reports yet'))
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                itemBuilder: (_, i) {
                  final r = list[i];
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: const Icon(Icons.description),
                      title: Text(r.testName ?? 'Report #${r.id}'),
                      subtitle: r.uploadedAt != null ? Text(r.uploadedAt!) : null,
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => context.push('/labs/report/${r.id}'),
                    ),
                  );
                },
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
    );
  }
}
