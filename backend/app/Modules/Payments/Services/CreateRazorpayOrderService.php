<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;

class CreateRazorpayOrderService
{
    public function __construct(
        private RazorpayClient $razorpay
    ) {}

    /**
     * Create Payment record and Razorpay order; return razorpay_order_id and amount for client.
     */
    public function createForOrder(Order $order): Payment
    {
        $existing = Payment::query()->where('order_id', $order->id)->whereIn('status', [Payment::STATUS_CREATED, Payment::STATUS_AUTHORIZED])->first();
        if ($existing) {
            return $existing;
        }

        $amountPaise = (int) round($order->total_amount * 100);
        $currency = $order->currency ?? 'INR';
        $receipt = 'order_' . $order->order_number;

        $razorpayOrder = $this->razorpay->createOrder($amountPaise, $currency, ['receipt' => $receipt]);

        return Payment::query()->create([
            'order_id' => $order->id,
            'razorpay_order_id' => $razorpayOrder->id,
            'payment_id' => null,
            'signature' => null,
            'status' => Payment::STATUS_CREATED,
            'amount' => $order->total_amount,
            'currency' => $currency,
            'method' => null,
            'meta' => null,
        ]);
    }
}
