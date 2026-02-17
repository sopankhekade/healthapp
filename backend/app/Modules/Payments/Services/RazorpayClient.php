<?php

namespace App\Modules\Payments\Services;

use Razorpay\Api\Api;

class RazorpayClient
{
    private Api $api;

    public function __construct()
    {
        $this->api = new Api(
            config('razorpay.key_id'),
            config('razorpay.key_secret')
        );
    }

    public function api(): Api
    {
        return $this->api;
    }

    /**
     * Create a Razorpay order (amount in paise for INR).
     */
    public function createOrder(int $amountPaise, string $currency = 'INR', array $options = []): \Razorpay\Api\Order
    {
        $payload = array_merge([
            'amount' => $amountPaise,
            'currency' => $currency,
            'receipt' => $options['receipt'] ?? 'rcpt_' . uniqid(),
        ], $options);
        return $this->api->order->create($payload);
    }

    public function fetchPayment(string $paymentId): \Razorpay\Api\Payment
    {
        return $this->api->payment->fetch($paymentId);
    }

    public function fetchOrder(string $orderId): \Razorpay\Api\Order
    {
        return $this->api->order->fetch($orderId);
    }

    /**
     * Verify webhook signature. Body must be raw JSON string.
     */
    public static function verifyWebhookSignature(string $rawBody, string $signature, string $secret): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * Verify payment success signature from client (order_id|payment_id signed with key_secret).
     */
    public function verifyPaymentSignature(string $razorpayOrderId, string $razorpayPaymentId, string $razorpaySignature): void
    {
        $this->api->utility->verifyPaymentSignature([
            'razorpay_order_id' => $razorpayOrderId,
            'razorpay_payment_id' => $razorpayPaymentId,
            'razorpay_signature' => $razorpaySignature,
        ]);
    }

    /**
     * Create refund (amount in paise).
     */
    public function createRefund(string $paymentId, int $amountPaise, ?string $notes = null): \Razorpay\Api\Refund
    {
        $payload = ['amount' => $amountPaise];
        if ($notes !== null) {
            $payload['notes'] = ['reason' => $notes];
        }
        return $this->api->payment->fetch($paymentId)->refund($payload);
    }
}
