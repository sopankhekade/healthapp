import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/realtime/reverb_provider.dart';
import '../../data/models/order_model.dart';
import '../providers/orders_provider.dart';

class OrderTrackingPage extends ConsumerStatefulWidget {
  const OrderTrackingPage({super.key, required this.orderId});

  final String orderId;

  @override
  ConsumerState<OrderTrackingPage> createState() => _OrderTrackingPageState();
}

class _OrderTrackingPageState extends ConsumerState<OrderTrackingPage> {
  StreamSubscription? _reverbSub;

  @override
  void initState() {
    super.initState();
    final client = ref.read(reverbClientProvider);
    client.connect();
    _reverbSub = client.events.where((e) => e.event == 'order.updated').listen((_) {
      ref.invalidate(orderDetailProvider(widget.orderId));
    });
  }

  @override
  void dispose() {
    _reverbSub?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final async = ref.watch(orderDetailProvider(widget.orderId));

    return Scaffold(
      appBar: AppBar(
        title: const Text('Order tracking'),
        leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: async.when(
        data: (order) {
          if (order == null) return const Center(child: Text('Order not found'));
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
                        Text('Order #${order.orderNumber}', style: Theme.of(context).textTheme.titleLarge),
                        const SizedBox(height: 4),
                        Text(order.statusLabel ?? order.status, style: TextStyle(color: AppColors.primary)),
                        if (order.total != null) Text('₹${order.total!.toStringAsFixed(0)}'),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 24),
                Text('Timeline', style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 12),
                ...(order.timeline ?? []).map((step) => _TimelineStep(step: step)),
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

class _TimelineStep extends StatelessWidget {
  const _TimelineStep({required this.step});

  final OrderStatusStep step;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 16),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(
            step.isCompleted ? Icons.check_circle : Icons.radio_button_unchecked,
            color: step.isCompleted ? AppColors.success : AppColors.onSurfaceVariant,
            size: 24,
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(step.label, style: Theme.of(context).textTheme.bodyLarge),
                if (step.completedAt != null) Text(step.completedAt!, style: Theme.of(context).textTheme.bodySmall),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
