<?php

namespace App\Modules\Payments\Http\Controllers\Api;

use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Http\Requests/CreatePaymentRequest;
use App\Modules\Payments\Http\Requests/CreateRefundRequest;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\CreateRazorpayOrderService;
use App\Modules\Payments\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PaymentController extends Controller
{
    public function __construct(
        private CreateRazorpayOrderService $createOrder,
        private RefundService $refundService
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
}
