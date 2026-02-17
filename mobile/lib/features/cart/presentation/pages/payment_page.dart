import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:razorpay_flutter/razorpay_flutter.dart';

import '../../../../core/router/app_router.dart';
import '../../../../core/theme/app_colors.dart';
import '../../data/models/checkout_models.dart';
import '../providers/cart_provider.dart';

enum PaymentStatus {
  idle,
  creatingOrder,
  openingCheckout,
  verifying,
  success,
  failed,
}

class PaymentPage extends ConsumerStatefulWidget {
  const PaymentPage({
    super.key,
    required this.orderId,
    required this.orderNumber,
    required this.totalAmount,
  });

  final int orderId;
  final String orderNumber;
  final double totalAmount;

  @override
  ConsumerState<PaymentPage> createState() => _PaymentPageState();
}

class _PaymentPageState extends ConsumerState<PaymentPage> {
  late final Razorpay _razorpay;
  PaymentStatus _status = PaymentStatus.idle;
  String? _error;
  RazorpayCheckoutOptions? _options;
  String? _successPaymentId;
  String? _successSignature;

  @override
  void initState() {
    super.initState();
    _razorpay = Razorpay();
    _razorpay.on(Razorpay.EVENT_PAYMENT_SUCCESS, _handlePaymentSuccess);
    _razorpay.on(Razorpay.EVENT_PAYMENT_ERROR, _handlePaymentError);
  }

  @override
  void dispose() {
    _razorpay.clear();
    _razorpay.close();
    super.dispose();
  }

  void _handlePaymentSuccess(PaymentSuccessResponse response) {
    if (!mounted) return;
    setState(() {
      _successPaymentId = response.paymentId;
      _successSignature = response.signature;
      _status = PaymentStatus.verifying;
      _error = null;
    });
    _verifyAndFinish();
  }

  void _handlePaymentError(PaymentFailureResponse response) {
    if (!mounted) return;
    setState(() {
      _status = PaymentStatus.failed;
      _error = response.message ?? 'Payment failed (${response.code})';
    });
  }

  Future<void> _verifyAndFinish() async {
    if (_successPaymentId == null || _successSignature == null || _options == null) return;
    try {
      await ref.read(paymentRepositoryProvider).verifyPayment(
            razorpayOrderId: _options!.razorpayOrderId,
            razorpayPaymentId: _successPaymentId!,
            razorpaySignature: _successSignature!,
          );
      if (!mounted) return;
      setState(() { _status = PaymentStatus.success; _error = null; });
      ref.read(cartItemsProvider.notifier).state = [];
      ref.read(selectedAddressIdProvider.notifier).state = null;
      await Future.delayed(const Duration(milliseconds: 1500));
      if (!mounted) return;
      context.go(AppRouter.orders);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _status = PaymentStatus.failed;
        _error = 'Verification failed: $e';
      });
    }
  }

  Future<void> _startPayment() async {
    if (widget.orderId <= 0) {
      setState(() { _status = PaymentStatus.failed; _error = 'Invalid order'; });
      return;
    }
    setState(() { _status = PaymentStatus.creatingOrder; _error = null; });
    try {
      final options = await ref.read(paymentRepositoryProvider).createRazorpayOrder(widget.orderId);
      if (!mounted) return;
      setState(() {
        _options = options;
        _status = PaymentStatus.openingCheckout;
      });
      _razorpay.open({
        'key': options.keyId,
        'amount': options.amountPaise,
        'currency': options.currency,
        'order_id': options.razorpayOrderId,
        'name': 'HealthApp',
        'description': 'Order ${widget.orderNumber}',
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _status = PaymentStatus.failed;
        _error = e.toString();
      });
    }
  }

  void _retry() {
    setState(() { _status = PaymentStatus.idle; _error = null; });
    _startPayment();
  }

  @override
  Widget build(BuildContext context) {
    final isBusy = _status == PaymentStatus.creatingOrder ||
        _status == PaymentStatus.openingCheckout ||
        _status == PaymentStatus.verifying;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Payment'),
        leading: isBusy ? null : IconButton(icon: const Icon(Icons.arrow_back), onPressed: () => context.pop()),
      ),
      body: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  children: [
                    Icon(
                      _status == PaymentStatus.success ? Icons.check_circle : Icons.payment,
                      size: 48,
                      color: _status == PaymentStatus.success ? AppColors.success : AppColors.primary,
                    ),
                    const SizedBox(height: 16),
                    Text(
                      _statusLabel,
                      style: Theme.of(context).textTheme.titleMedium,
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 8),
                    Text(
                      '₹${widget.totalAmount.toStringAsFixed(0)}',
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: AppColors.primary),
                    ),
                    if (widget.orderNumber.isNotEmpty)
                      Text('Order ${widget.orderNumber}', style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
            ),
            if (_error != null) ...[
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: AppColors.error.withOpacity(0.1),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Row(
                  children: [
                    Icon(Icons.error_outline, color: AppColors.error, size: 20),
                    const SizedBox(width: 8),
                    Expanded(child: Text(_error!, style: TextStyle(color: AppColors.error, fontSize: 13))),
                  ],
                ),
              ),
            ],
            const Spacer(),
            if (_status == PaymentStatus.success)
              const Center(child: Text('Payment successful. Redirecting...'))
            else if (_status == PaymentStatus.failed) ...[
              FilledButton(
                onPressed: _retry,
                child: const Text('Try again'),
              ),
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: () => context.pop(),
                child: const Text('Back to checkout'),
              ),
            ] else
              FilledButton(
                onPressed: isBusy ? null : _startPayment,
                child: isBusy
                    ? Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2)),
                          const SizedBox(width: 12),
                          Text(_status == PaymentStatus.verifying ? 'Verifying...' : 'Opening checkout...'),
                        ],
                      )
                    : const Text('Pay with Razorpay'),
              ),
          ],
        ),
      ),
    );
  }

  String get _statusLabel {
    switch (_status) {
      case PaymentStatus.success:
        return 'Payment successful';
      case PaymentStatus.failed:
        return 'Payment failed';
      case PaymentStatus.verifying:
        return 'Verifying payment...';
      case PaymentStatus.creatingOrder:
      case PaymentStatus.openingCheckout:
        return 'Preparing payment...';
      default:
        return 'Amount to pay';
    }
  }
}
