import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../data/models/lab_models.dart';
import '../providers/labs_provider.dart';

class LabTestsPage extends ConsumerWidget {
  const LabTestsPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Tests & packages'),
          leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
          bottom: const TabBar(tabs: [Tab(text: 'Tests'), Tab(text: 'Packages')]),
        ),
        body: TabBarView(
          children: [
            _TestsList(),
            _PackagesList(),
          ],
        ),
      ),
    );
  }
}

class _TestsList extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(labTestsProvider);
    return async.when(
      data: (list) => list.isEmpty
          ? const Center(child: Text('No tests found'))
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              itemBuilder: (_, i) {
                final t = list[i];
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Text(t.name),
                    subtitle: t.price != null ? Text('₹${t.price!.toStringAsFixed(0)}') : null,
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('${AppRouter.labSlot}?test_id=${t.id}'),
                  ),
                );
              },
            ),
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => Center(child: Text('Error: $e')),
    );
  }
}

class _PackagesList extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(labPackagesProvider);
    return async.when(
      data: (list) => list.isEmpty
          ? const Center(child: Text('No packages found'))
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              itemBuilder: (_, i) {
                final p = list[i];
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    title: Text(p.name),
                    subtitle: Text('${p.testsCount} tests • ₹${p.price?.toStringAsFixed(0) ?? "-"}'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('${AppRouter.labSlot}?package_id=${p.id}'),
                  ),
                );
              },
            ),
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (e, _) => Center(child: Text('Error: $e')),
    );
  }
}
