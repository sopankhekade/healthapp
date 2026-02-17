<?php

namespace App\Modules\Payments\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\OrderState;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentWebhookEvent;
use Illuminate\Support\Facades\DB;

class WebhookHandlerService
{
    public function __construct(
        private RazorpayClient $razorpay,
        private LedgerService $ledger
    ) {}

    /**
     * Idempotent: if event_id already processed, return true without updating.
     */
    public function handleEvent(string $eventId, string $eventType, array $payload): bool
    {
        $existing = PaymentWebhookEvent::query()->where('razorpay_event_id', $eventId)->first();
        if ($existing && $existing->processed_at !== null) {
            return true;
        }

        $event = PaymentWebhookEvent::query()->firstOrCreate(
            ['razorpay_event_id' => $eventId],
            ['event_type' => $eventType]
        );
        if ($event->processed_at !== null) {
            return true;
        }

        DB::beginTransaction();
        try {
            match ($eventType) {
                'payment.captured' => $this->handlePaymentCaptured($payload),
                'payment.failed' => $this->handlePaymentFailed($payload),
                'refund.processed' => $this->handleRefundProcessed($payload),
                default => null,
            };
            $event->update(['processed_at' => now()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return true;
    }

    private function handlePaymentCaptured(array $payload): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        if (! $paymentEntity) {
            return;
        }
        $razorpayPaymentId = $paymentEntity['id'] ?? null;
        if (! $razorpayPaymentId) {
            return;
        }

        $payment = Payment::query()->where('payment_id', $razorpayPaymentId)->first();
        if (! $payment) {
            $razorpayOrderId = $paymentEntity['order_id'] ?? null;
            $payment = Payment::query()->where('razorpay_order_id', $razorpayOrderId)->first();
            if ($payment) {
                $payment->update([
                    'payment_id' => $razorpayPaymentId,
                    'status' => Payment::STATUS_CAPTURED,
                    'method' => $paymentEntity['method'] ?? null,
                    'meta' => $paymentEntity,
                    'captured_at' => now(),
                ]);
            } else {
                return;
            }
        } else {
            if ($payment->status === Payment::STATUS_CAPTURED) {
                return;
            }
            $payment->update([
                'status' => Payment::STATUS_CAPTURED,
                'method' => $paymentEntity['method'] ?? $payment->method,
                'meta' => $paymentEntity,
                'captured_at' => now(),
            ]);
        }

        $order = $payment->order;
        if ($order && $order->status === \App\Modules\Orders\OrderState::PAYMENT_PENDING) {
            $order->transitionsTo(OrderState::PAID, 'Payment captured via webhook');
            foreach ($order->subOrders as $subOrder) {
                $subOrder->transitionsTo(OrderState::PAID, 'Payment captured');
            }
        }

        $this->ledger->recordPaymentCaptured(
            $payment->id,
            $payment->order_id,
            $payment->order->user_id,
            (float) $payment->amount,
            $payment->currency
        );
    }

    private function handlePaymentFailed(array $payload): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        if (! $paymentEntity) {
            return;
        }
        $razorpayPaymentId = $paymentEntity['id'] ?? null;
        $razorpayOrderId = $paymentEntity['order_id'] ?? null;
        $payment = Payment::query()
            ->where('payment_id', $razorpayPaymentId)
            ->orWhere('razorpay_order_id', $razorpayOrderId)
            ->first();
        if ($payment && $payment->status !== Payment::STATUS_FAILED) {
            $payment->update(['status' => Payment::STATUS_FAILED]);
            $order = $payment->order;
            if ($order && $order->status === OrderState::PAYMENT_PENDING) {
                $order->transitionsTo(OrderState::FAILED, 'Payment failed');
                foreach ($order->subOrders as $subOrder) {
                    $subOrder->transitionsTo(OrderState::FAILED, 'Payment failed');
                }
            }
        }
    }

    private function handleRefundProcessed(array $payload): void
    {
        $refundEntity = $payload['payload']['refund']['entity'] ?? null;
        if (! $refundEntity) {
            return;
        }
        $razorpayRefundId = $refundEntity['id'] ?? null;
        if (! $razorpayRefundId) {
            return;
        }
        $refund = \App\Modules\Payments\Models\Refund::query()->where('razorpay_refund_id', $razorpayRefundId)->first();
        if ($refund && $refund->status !== \App\Modules\Payments\Models\Refund::STATUS_PROCESSED) {
            $refund->update(['status' => \App\Modules\Payments\Models\Refund::STATUS_PROCESSED, 'processed_at' => now()]);
            $payment = $refund->payment;
            if ($payment) {
                $payment->update(['status' => Payment::STATUS_REFUNDED]);
            }
            $this->ledger->recordRefundProcessed(
                $refund->id,
                $refund->payment_id,
                $refund->order_id,
                $refund->order->user_id,
                (float) $refund->amount,
                $refund->payment->currency ?? 'INR'
            );
        }
    }
}
