import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../providers/cart_provider.dart';

class CartPage extends ConsumerWidget {
  const CartPage({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final items = ref.watch(cartItemsProvider);
    final total = ref.watch(cartTotalProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Cart'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: items.isEmpty
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.shopping_cart_outlined, size: 80, color: AppColors.onSurfaceVariant),
                  const SizedBox(height: 16),
                  const Text('Your cart is empty'),
                  const SizedBox(height: 24),
                  FilledButton(
                    onPressed: () => context.go(AppRouter.home),
                    child: const Text('Browse medicines'),
                  ),
                ],
              ),
            )
          : Column(
              children: [
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: items.length,
                    itemBuilder: (_, i) {
                      final item = items[i];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          leading: item.imageUrl != null
                              ? Image.network(item.imageUrl!, width: 48, height: 48, fit: BoxFit.cover)
                              : const Icon(Icons.medication),
                          title: Text(item.name),
                          subtitle: Text('₹${item.price.toStringAsFixed(0)} × ${item.quantity}'),
                          trailing: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              IconButton(
                                icon: const Icon(Icons.remove_circle_outline),
                                onPressed: () {
                                  if (item.quantity > 1) {
                                    ref.read(cartItemsProvider.notifier).update((list) {
                                      final idx = list.indexWhere((e) => e.productId == item.productId);
                                      if (idx < 0) return list;
                                      final newList = list.map((e) => e.productId == item.productId
                                          ? CartItem(productId: e.productId, name: e.name, imageUrl: e.imageUrl, price: e.price, quantity: e.quantity - 1)
                                          : e).toList();
                                      return newList;
                                    });
                                  }
                                },
                              ),
                              Text('${item.quantity}'),
                              IconButton(
                                icon: const Icon(Icons.add_circle_outline),
                                onPressed: () {
                                  ref.read(cartItemsProvider.notifier).update((list) {
                                    final idx = list.indexWhere((e) => e.productId == item.productId);
                                    if (idx < 0) return list;
                                    return list.map((e) => e.productId == item.productId
                                        ? CartItem(productId: e.productId, name: e.name, imageUrl: e.imageUrl, price: e.price, quantity: e.quantity + 1)
                                        : e).toList();
                                  });
                                },
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(color: Theme.of(context).colorScheme.surface),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('Total', style: Theme.of(context).textTheme.titleMedium),
                      Text('₹${total.toStringAsFixed(0)}', style: Theme.of(context).textTheme.titleLarge?.copyWith(color: AppColors.primary)),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(16),
                  child: SizedBox(
                    width: double.infinity,
                    child: FilledButton(
                      onPressed: () => context.push(AppRouter.addressList),
                      child: const Text('Proceed to checkout'),
                    ),
                  ),
                ),
              ],
            ),
    );
  }
}
