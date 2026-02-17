import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../data/models/product_model.dart';
import '../providers/catalog_provider.dart';

class SubstitutesPage extends ConsumerWidget {
  const SubstitutesPage({super.key, required this.productId});

  final String productId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(substitutesListProvider(productId));

    return Scaffold(
      appBar: AppBar(title: const Text('Substitutes')),
      body: async.when(
        data: (list) => list.isEmpty
            ? const Center(child: Text('No substitutes found'))
            : ListView.builder(
                padding: const EdgeInsets.all(12),
                itemCount: list.length,
                itemBuilder: (_, i) => Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: list[i].imageUrl != null
                        ? Image.network(list[i].imageUrl!, width: 48, height: 48, fit: BoxFit.cover)
                        : const Icon(Icons.medication),
                    title: Text(list[i].name),
                    subtitle: list[i].price != null ? Text('₹${list[i].price!.toStringAsFixed(0)}') : null,
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => context.push('/product/${list[i].id}'),
                  ),
                ),
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
    );
  }
}
