import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/router/app_router.dart';
import '../../data/models/address_model.dart';
import '../providers/cart_provider.dart';

class CheckoutPage extends ConsumerStatefulWidget {
  const CheckoutPage({super.key});

  @override
  ConsumerState<CheckoutPage> createState() => _CheckoutPageState();
}

class _CheckoutPageState extends ConsumerState<CheckoutPage> {
  bool _loading = false;
  String? _error;

  Future<void> _proceedToPayment() async {
    final selectedId = ref.read(selectedAddressIdProvider);
    if (selectedId == null) {
      setState(() => _error = 'Please select an address');
      return;
    }
    setState(() { _loading = true; _error = null; });
    try {
      final repo = ref.read(paymentRepositoryProvider);
      final result = await repo.createOrderFromCart(selectedId);
      if (!mounted) return;
      context.push(AppRouter.payment, extra: {
        'order_id': result.orderId,
        'order_number': result.orderNumber,
        'total_amount': result.totalAmount,
      });
    } catch (e) {
      if (mounted) setState(() { _error = e.toString(); _loading = false; });
      return;
    }
    if (mounted) setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    final items = ref.watch(cartItemsProvider);
    final total = ref.watch(cartTotalProvider);
    final addresses = ref.watch(addressesProvider);
    final selectedId = ref.watch(selectedAddressIdProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Checkout'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Delivery address', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            addresses.when(
              data: (list) {
                AddressModel? a;
                try { a = list.firstWhere((e) => e.id == selectedId); } catch (_) {}
                if (a == null) return const Text('Select an address');
                return Card(child: ListTile(title: Text(a.label), subtitle: Text(a.fullAddress)));
              },
              loading: () => const CircularProgressIndicator(),
              error: (e, _) => Text('Error: $e'),
            ),
            if (_error != null) ...[
              const SizedBox(height: 8),
              Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ],
            const SizedBox(height: 24),
            Text('Order summary', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            ...items.map((e) => ListTile(title: Text(e.name), trailing: Text('₹${(e.price * e.quantity).toStringAsFixed(0)}'))),
            const Divider(),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text('Total', style: Theme.of(context).textTheme.titleMedium),
                Text('₹${total.toStringAsFixed(0)}', style: Theme.of(context).textTheme.titleLarge),
              ],
            ),
          ],
        ),
      ),
      bottomNavigationBar: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: _loading ? null : _proceedToPayment,
            child: _loading
                ? const SizedBox(height: 22, width: 22, child: CircularProgressIndicator(strokeWidth: 2))
                : const Text('Pay with Razorpay'),
          ),
        ),
      ),
    );
  }
}
