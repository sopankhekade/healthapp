<?php

namespace App\Modules\Payments\Http\Controllers\Api;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\OrderState;
use App\Modules\Payments\Http\Requests/CreatePaymentRequest;
use App\Modules\Payments\Http\Requests/CreateRefundRequest;
use App\Modules\Payments\Http\Requests\VerifyPaymentRequest;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\CreateRazorpayOrderService;
use App\Modules\Payments\Services\LedgerService;
use App\Modules\Payments\Services\RazorpayClient;
use App\Modules\Payments\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function __construct(
        private CreateRazorpayOrderService $createOrder,
        private RefundService $refundService,
        private RazorpayClient $razorpay,
        private LedgerService $ledger
    ) {}

    /**
     * Create Razorpay order for an order; returns razorpay_order_id and key for client-side checkout.
     */
    public function createOrder(CreatePaymentRequest $request): JsonResponse
    {
        $order = Order::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($request->validated('order_id'));
        if ($order->status !== \App\Modules\Orders\OrderState::PAYMENT_PENDING) {
            return response()->json(['message' => 'Order is not in payment pending state'], 422);
        }
        $payment = $this->createOrder->createForOrder($order);
        return response()->json([
            'data' => [
                'payment_id' => $payment->id,
                'razorpay_order_id' => $payment->razorpay_order_id,
                'amount' => (int) round($payment->amount * 100),
                'currency' => $payment->currency,
                'key_id' => config('razorpay.key_id'),
            ],
        ], 201);
    }

    /**
     * Create refund for a captured payment.
     */
    public function createRefund(CreateRefundRequest $request, int $paymentId): JsonResponse
    {
        $payment = Payment::query()->where('id', $paymentId)->with('order')->firstOrFail();
        if ($payment->order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        try {
            $refund = $this->refundService->createRefund(
                $payment,
                $request->validated('amount'),
                $request->validated('reason')
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json([
            'data' => [
                'id' => $refund->id,
                'razorpay_refund_id' => $refund->razorpay_refund_id,
                'amount' => $refund->amount,
                'status' => $refund->status,
            ],
        ], 201);
    }

    /**
     * Verify payment after Razorpay checkout success. Verifies signature, updates Payment and Order.
     */
    public function verify(VerifyPaymentRequest $request): JsonResponse
    {
        $payment = Payment::query()
            ->where('razorpay_order_id', $request->validated('razorpay_order_id'))
            ->with('order')
            ->firstOrFail();

        if ($payment->order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($payment->status === Payment::STATUS_CAPTURED) {
            return response()->json([
                'data' => [
                    'order_id' => $payment->order_id,
                    'order_number' => $payment->order->order_number,
                    'status' => 'captured',
                ],
            ]);
        }

        try {
            $this->razorpay->verifyPaymentSignature(
                $request->validated('razorpay_order_id'),
                $request->validated('razorpay_payment_id'),
                $request->validated('razorpay_signature')
            );
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Invalid payment signature'], 400);
        }

        DB::transaction(function () use ($payment, $request) {
            $payment->update([
                'payment_id' => $request->validated('razorpay_payment_id'),
                'signature' => $request->validated('razorpay_signature'),
                'status' => Payment::STATUS_CAPTURED,
                'captured_at' => now(),
            ]);

            $order = $payment->order;
            if ($order->status === OrderState::PAYMENT_PENDING) {
                $order->transitionsTo(OrderState::PAID, 'Payment verified from app');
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
        });

        return response()->json([
            'data' => [
                'order_id' => $payment->order_id,
                'order_number' => $payment->order->order_number,
                'status' => 'captured',
            ],
        ]);
    }
}
