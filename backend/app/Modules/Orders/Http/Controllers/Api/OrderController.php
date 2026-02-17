<?php

namespace App\Modules\Orders\Http\Controllers\Api;

use App\Modules\Orders\Http\Requests\OrderTransitionRequest;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\OrderState;
use App\Modules\Orders\Services\InventoryReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class OrderController extends Controller
{
    public function __construct(
        private InventoryReservationService $reservations
    ) {}

    /**
     * Track order by id or order_number (for app).
     */
    public function show(Request $request, string $idOrNumber): JsonResponse
    {
        $query = Order::query()
            ->with(['subOrders.items', 'statusHistory' => fn ($q) => $q->orderBy('created_at')])
            ->where('user_id', $request->user()->id);

        $order = is_numeric($idOrNumber)
            ? $query->find($idOrNumber)
            : $query->where('order_number', $idOrNumber)->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $subOrderHistory = [];
        foreach ($order->subOrders as $so) {
            $subOrderHistory[$so->id] = $order->statusHistory
                ->where('sub_order_id', $so->id)
                ->values()
                ->map(fn ($h) => [
                    'from_status' => $h->from_status,
                    'to_status' => $h->to_status,
                    'notes' => $h->notes,
                    'created_at' => $h->created_at?->toIso8601String(),
                ])
                ->all();
        }

        return response()->json([
            'data' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'subtotal' => $order->subtotal,
                'shipping_amount' => $order->shipping_amount,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'created_at' => $order->created_at?->toIso8601String(),
                'status_history' => $order->statusHistory
                    ->whereNull('sub_order_id')
                    ->values()
                    ->map(fn ($h) => [
                        'from_status' => $h->from_status,
                        'to_status' => $h->to_status,
                        'notes' => $h->notes,
                        'created_at' => $h->created_at?->toIso8601String(),
                    ])
                    ->all(),
                'sub_orders' => $order->subOrders->map(fn ($so) => [
                    'id' => $so->id,
                    'sub_order_number' => $so->sub_order_number,
                    'partner_type' => $so->partner_type,
                    'pharmacy_id' => $so->pharmacy_id,
                    'status' => $so->status,
                    'total_amount' => $so->total_amount,
                    'status_history' => $subOrderHistory[$so->id] ?? [],
                    'items' => $so->items->map(fn ($i) => [
                        'name' => $i->name,
                        'qty' => $i->qty,
                        'unit_price' => $i->unit_price,
                        'total_price' => $i->total_price,
                    ])->all(),
                ])->all(),
            ],
        ]);
    }

    /**
     * List orders for current user.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with('subOrders')
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * Transition order status (validates state machine). On CONFIRMED commits inventory; on CANCELLED/FAILED releases.
     */
    public function transition(OrderTransitionRequest $request, string $id): JsonResponse
    {
        $order = Order::query()->with('subOrders')->findOrFail($id);
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        $toStatus = $request->validated('to_status');
        $notes = $request->validated('notes');

        if (! $order->canTransitionTo($toStatus)) {
            return response()->json(['message' => "Invalid transition: {$order->status} -> {$toStatus}"], 422);
        }

        try {
            $order->transitionsTo($toStatus, $notes);
            foreach ($order->subOrders as $subOrder) {
                $subOrder->transitionsTo($toStatus, $notes);
            }
            if ($toStatus === OrderState::CONFIRMED) {
                foreach ($order->subOrders as $subOrder) {
                    $this->reservations->commitForSubOrder($subOrder);
                }
            }
            if (in_array($toStatus, [OrderState::CANCELLED, OrderState::FAILED], true)) {
                $this->reservations->releaseForOrder($order);
            }
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $order->fresh(['subOrders'])]);
    }
}
