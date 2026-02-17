import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../cart/presentation/providers/cart_provider.dart';
import '../providers/catalog_provider.dart';

class ProductDetailPage extends ConsumerWidget {
  const ProductDetailPage({super.key, required this.productId});

  final String productId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(productDetailProvider(productId));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Product'),
        actions: [
          IconButton(
            icon: const Icon(Icons.shopping_cart_outlined),
            onPressed: () => context.push(AppRouter.cart),
          ),
        ],
      ),
      body: async.when(
        data: (product) {
          if (product == null) return const Center(child: Text('Not found'));
          return SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (product.imageUrl != null)
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Image.network(product.imageUrl!, height: 200, width: double.infinity, fit: BoxFit.cover),
                  )
                else
                  Container(
                    height: 200,
                    width: double.infinity,
                    decoration: BoxDecoration(color: AppColors.surfaceVariant, borderRadius: BorderRadius.circular(12)),
                    child: const Icon(Icons.medication, size: 80),
                  ),
                const SizedBox(height: 16),
                Text(product.name, style: Theme.of(context).textTheme.headlineSmall),
                if (product.description != null) ...[
                  const SizedBox(height: 8),
                  Text(product.description!, style: Theme.of(context).textTheme.bodyMedium),
                ],
                const SizedBox(height: 16),
                Row(
                  children: [
                    if (product.price != null)
                      Text('₹${product.price!.toStringAsFixed(0)}', style: Theme.of(context).textTheme.titleLarge?.copyWith(color: AppColors.primary)),
                    if (product.mrp != null && product.mrp != product.price) ...[
                      const SizedBox(width: 8),
                      Text('₹${product.mrp!.toStringAsFixed(0)}', style: TextStyle(decoration: TextDecoration.lineThrough, color: AppColors.onSurfaceVariant)),
                    ],
                  ],
                ),
                const SizedBox(height: 24),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: () {
                      final cart = ref.read(cartItemsProvider.notifier);
                      cart.update((list) {
                        final idx = list.indexWhere((e) => e.productId == product.id);
                        final newList = List<CartItem>.from(list);
                        if (idx >= 0) {
                          final old = newList[idx];
                          newList[idx] = CartItem(
                            productId: old.productId,
                            name: old.name,
                            imageUrl: old.imageUrl,
                            price: old.price,
                            quantity: old.quantity + 1,
                          );
                        } else {
                          newList.add(CartItem(
                            productId: product.id,
                            name: product.name,
                            imageUrl: product.imageUrl,
                            price: product.price ?? 0,
                          ));
                        }
                        return newList;
                      });
                      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Added to cart')));
                    },
                    icon: const Icon(Icons.add_shopping_cart),
                    label: const Text('Add to cart'),
                  ),
                ),
                const SizedBox(height: 16),
                TextButton.icon(
                  onPressed: () => context.push('/product/$productId/substitutes'),
                  icon: const Icon(Icons.swap_horiz),
                  label: const Text('View substitutes'),
                ),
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
