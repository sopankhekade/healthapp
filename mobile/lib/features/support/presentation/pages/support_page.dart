import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_colors.dart';
import '../../data/models/support_models.dart';
import '../providers/support_provider.dart';

class SupportPage extends ConsumerWidget {
  const SupportPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(ticketsListProvider);

    return Scaffold(
      body: async.when(
        data: (list) => list.isEmpty
            ? Center(
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.support_agent, size: 64, color: AppColors.onSurfaceVariant),
                    const SizedBox(height: 16),
                    const Text('No support tickets yet'),
                  ],
                ),
              )
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                itemBuilder: (_, i) {
                  final t = list[i];
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: const Icon(Icons.chat_bubble_outline),
                      title: Text(t.subject),
                      subtitle: Text(t.status ?? 'Open'),
                      trailing: const Icon(Icons.chevron_right),
                      onTap: () => context.push('/support/${t.id}/chat'),
                    ),
                  );
                },
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () {
          // TODO: Create new ticket flow
          ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('New ticket: open create screen')));
        },
        icon: const Icon(Icons.add),
        label: const Text('New ticket'),
      ),
    );
  }
}
