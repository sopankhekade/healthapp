<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Refund;

class RefundService
{
    public function __construct(
        private RazorpayClient $razorpay,
        private LedgerService $ledger
    ) {}

    /**
     * Create refund via Razorpay and store; ledger entries written when webhook refund.processed is received.
     */
    public function createRefund(Payment $payment, float $amount, ?string $reason = null): Refund
    {
        if (! $payment->isCaptured()) {
            throw new \RuntimeException('Payment must be captured to refund');
        }
        $refundedTotal = $payment->refunds()->where('status', Refund::STATUS_PROCESSED)->sum('amount');
        $refundedTotal += $payment->refunds()->where('status', Refund::STATUS_PENDING)->sum('amount');
        if ($refundedTotal + $amount > (float) $payment->amount) {
            throw new \RuntimeException('Refund amount exceeds available');
        }
        $amountPaise = (int) round($amount * 100);
        $razorpayRefund = $this->razorpay->createRefund($payment->payment_id, $amountPaise, $reason);
        $refund = Refund::query()->create([
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'razorpay_refund_id' => $razorpayRefund->id,
            'amount' => $amount,
            'status' => Refund::STATUS_PENDING,
            'reason' => $reason,
        ]);
        if ($razorpayRefund->status === 'processed') {
            $refund->update(['status' => Refund::STATUS_PROCESSED, 'processed_at' => now()]);
            $payment->update(['status' => Payment::STATUS_REFUNDED]);
            $this->ledger->recordRefundProcessed($refund->id, $payment->id, $payment->order_id, $payment->order->user_id, $amount, $payment->currency);
        }
        return $refund;
    }
}
