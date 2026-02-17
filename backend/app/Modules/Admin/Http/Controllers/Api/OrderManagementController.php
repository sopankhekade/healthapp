<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\SubOrder;
use App\Modules\Orders\OrderState;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class OrderManagementController extends Controller
{
    public function __construct(private RefundService $refundService) {}

    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = Order::query()->findOrFail($id);
        if (! $order->canTransitionTo(OrderState::CANCELLED)) {
            return response()->json(['message' => 'Order cannot be cancelled in current state'], 422);
        }
        $order->transitionsTo(OrderState::CANCELLED, 'Cancelled by admin');
        foreach ($order->subOrders as $sub) {
            if ($sub->canTransitionTo(OrderState::CANCELLED)) {
                $sub->transitionsTo(OrderState::CANCELLED, 'Cancelled by admin');
            }
        }
        return response()->json(['message' => 'Order cancelled']);
    }

    public function refund(Request $request, int $id): JsonResponse
    {
        $request->validate(['amount' => 'required|numeric|min:0.01', 'reason' => 'nullable|string|max:500']);
        $order = Order::query()->findOrFail($id);
        $payment = Payment::query()->where('order_id', $order->id)->where('status', 'captured')->first();
        if (! $payment) {
            return response()->json(['message' => 'No captured payment found for this order'], 422);
        }
        $refund = $this->refundService->createRefund($payment, (float) $request->input('amount'), $request->input('reason'));
        if ($order->canTransitionTo(OrderState::REFUND_PENDING)) {
            $order->transitionsTo(OrderState::REFUND_PENDING, 'Refund initiated by admin');
        } else {
            $order->update(['status' => OrderState::REFUND_PENDING]);
        }
        return response()->json(['message' => 'Refund initiated', 'refund_id' => $refund->id]);
    }

    public function assignPartner(Request $request, int $orderId): JsonResponse
    {
        $request->validate([
            'sub_order_id' => 'required|exists:sub_orders,id',
            'pharmacy_id' => 'required_without:lab_id|nullable|exists:pharmacies,id',
            'lab_id' => 'required_without:pharmacy_id|nullable|exists:labs,id',
        ]);
        $subOrder = SubOrder::query()->where('order_id', $orderId)->findOrFail($request->input('sub_order_id'));
        $updates = ['updated_at' => now()];
        if ($request->has('pharmacy_id')) {
            $updates['pharmacy_id'] = $request->input('pharmacy_id');
            $updates['lab_id'] = null;
        }
        if ($request->has('lab_id')) {
            $updates['lab_id'] = $request->input('lab_id');
            $updates['pharmacy_id'] = null;
        }
        $subOrder->update($updates);
        return response()->json(['message' => 'Partner assigned', 'sub_order' => $subOrder->fresh()]);
    }
}
