/// Result of placing order (cart checkout).
class CreateOrderResult {
  const CreateOrderResult({
    required this.orderId,
    required this.orderNumber,
    required this.totalAmount,
  });

  final int orderId;
  final String orderNumber;
  final double totalAmount;
}

/// Options to open Razorpay checkout (from backend create-order).
class RazorpayCheckoutOptions {
  const RazorpayCheckoutOptions({
    required this.paymentId,
    required this.razorpayOrderId,
    required this.amountPaise,
    required this.currency,
    required this.keyId,
  });

  final int paymentId;
  final String razorpayOrderId;
  final int amountPaise;
  final String currency;
  final String keyId;
}

/// Result of verify payment.
class VerifyPaymentResult {
  const VerifyPaymentResult({
    required this.orderId,
    required this.orderNumber,
    required this.status,
  });

  final int orderId;
  final String orderNumber;
  final String status;
}
