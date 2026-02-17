<?php

namespace App\Modules\Payments\Jobs;

use App\Modules\Orders\OrderState;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\LedgerService;
use App\Modules\Payments\Services\RazorpayClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ReconcileStuckPaymentsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private int $stuckAfterMinutes = 30
    ) {}

    public function handle(RazorpayClient $razorpay, LedgerService $ledger): void
    {
        $cutoff = now()->subMinutes($this->stuckAfterMinutes);
        $payments = Payment::query()
            ->whereIn('status', [Payment::STATUS_CREATED, Payment::STATUS_AUTHORIZED])
            ->where('created_at', '<', $cutoff)
            ->whereNotNull('razorpay_order_id')
            ->get();

        foreach ($payments as $payment) {
            try {
                $this->reconcileOne($payment, $razorpay, $ledger);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    private function reconcileOne(Payment $payment, RazorpayClient $razorpay, LedgerService $ledger): void
    {
        if (! $payment->payment_id) {
            return;
        }
        $razorpayPayment = $razorpay->fetchPayment($payment->payment_id);
        $status = $razorpayPayment->status ?? null;
        if ($status === 'captured' && $payment->status !== Payment::STATUS_CAPTURED) {
            $payment->update([
                'status' => Payment::STATUS_CAPTURED,
                'method' => $razorpayPayment->method ?? $payment->method,
                'captured_at' => now(),
            ]);
            $order = $payment->order;
            if ($order && $order->status === OrderState::PAYMENT_PENDING) {
                $order->transitionsTo(OrderState::PAID, 'Reconciled: payment captured');
                foreach ($order->subOrders as $subOrder) {
                    $subOrder->transitionsTo(OrderState::PAID, 'Reconciled');
                }
            }
            $ledger->recordPaymentCaptured($payment->id, $payment->order_id, $payment->order->user_id, (float) $payment->amount, $payment->currency);
        } elseif ($status === 'failed' && $payment->status !== Payment::STATUS_FAILED) {
            $payment->update(['status' => Payment::STATUS_FAILED]);
            $order = $payment->order;
            if ($order && $order->status === OrderState::PAYMENT_PENDING) {
                $order->transitionsTo(OrderState::FAILED, 'Reconciled: payment failed');
                foreach ($order->subOrders as $subOrder) {
                    $subOrder->transitionsTo(OrderState::FAILED, 'Reconciled');
                }
            }
        }
    }
}
