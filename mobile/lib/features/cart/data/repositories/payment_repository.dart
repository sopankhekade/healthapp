import 'package:dio/dio.dart';

import '../../../../core/providers/core_providers.dart';
import '../models/checkout_models.dart';

/// Creates order via cart checkout, creates Razorpay order, and verifies payment.
class PaymentRepository {
  PaymentRepository(this._dio);

  final Dio _dio;

  static const _base = '/api/v1';

  /// Place order from cart; returns order_id for payment.
  Future<CreateOrderResult> createOrderFromCart(int addressId) async {
    final response = await _dio.post<Map<String, dynamic>>(
      '$_base/cart/checkout',
      data: {'address_id': addressId},
    );
    if (response.statusCode != 201 || response.data == null) {
      throw Exception(response.data?['message'] ?? 'Failed to create order');
    }
    final data = response.data!['data'] as Map<String, dynamic>? ?? {};
    return CreateOrderResult(
      orderId: data['order_id'] as int,
      orderNumber: data['order_number'] as String? ?? '',
      totalAmount: (data['total_amount'] as num?)?.toDouble() ?? 0,
    );
  }

  /// Create Razorpay order for an existing order; returns options for checkout.
  Future<RazorpayCheckoutOptions> createRazorpayOrder(int orderId) async {
    final response = await _dio.post<Map<String, dynamic>>(
      '$_base/payments/create-order',
      data: {'order_id': orderId},
    );
    if (response.statusCode != 201 || response.data == null) {
      throw Exception(response.data?['message'] ?? 'Failed to create payment');
    }
    final data = response.data!['data'] as Map<String, dynamic>? ?? {};
    return RazorpayCheckoutOptions(
      paymentId: data['payment_id'] as int,
      razorpayOrderId: data['razorpay_order_id'] as String,
      amountPaise: data['amount'] as int,
      currency: data['currency'] as String? ?? 'INR',
      keyId: data['key_id'] as String,
    );
  }

  /// Verify payment after Razorpay success; throws on invalid signature.
  Future<VerifyPaymentResult> verifyPayment({
    required String razorpayOrderId,
    required String razorpayPaymentId,
    required String razorpaySignature,
  }) async {
    final response = await _dio.post<Map<String, dynamic>>(
      '$_base/payments/verify',
      data: {
        'razorpay_order_id': razorpayOrderId,
        'razorpay_payment_id': razorpayPaymentId,
        'razorpay_signature': razorpaySignature,
      },
    );
    if (response.statusCode != 200 || response.data == null) {
      throw Exception(response.data?['message'] ?? 'Verification failed');
    }
    final data = response.data!['data'] as Map<String, dynamic>? ?? {};
    return VerifyPaymentResult(
      orderId: data['order_id'] as int,
      orderNumber: data['order_number'] as String? ?? '',
      status: data['status'] as String? ?? 'captured',
    );
  }
}
