import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../data/models/address_model.dart';
import '../providers/cart_provider.dart';

class AddressListPage extends ConsumerWidget {
  const AddressListPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(addressesProvider);
    final selectedId = ref.watch(selectedAddressIdProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Select address'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
        actions: [
          TextButton(onPressed: () {}, child: const Text('Add new')),
        ],
      ),
      body: async.when(
        data: (list) => list.isEmpty
            ? const Center(child: Text('No addresses. Add one to continue.'))
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: list.length,
                itemBuilder: (_, i) {
                  final a = list[i];
                  final selected = a.id == selectedId;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: RadioListTile<int>(
                      value: a.id,
                      groupValue: selectedId,
                      onChanged: (v) {
                        ref.read(selectedAddressIdProvider.notifier).state = v;
                      },
                      title: Text(a.label),
                      subtitle: Text(a.fullAddress),
                      secondary: selected ? const Icon(Icons.check_circle, color: Colors.green) : null,
                    ),
                  );
                },
              ),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(child: Text('Error: $e')),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: selectedId == null
                ? null
                : () => context.push(AppRouter.checkout),
            child: const Text('Continue'),
          ),
        ),
      ),
    );
  }
}
