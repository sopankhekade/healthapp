<?php

namespace App\Modules\Orders;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderStatusHistory;
use App\Modules\Orders\Models\SubOrder;
use InvalidArgumentException;

final class OrderStateMachine
{
    public static function recordOrderTransition(Order $order, string $toStatus, ?string $notes = null): void
    {
        $from = $order->getRawOriginal('status') ?? $order->status;
        if (! OrderState::canTransitionOrder($from, $toStatus)) {
            throw new InvalidArgumentException("Invalid order transition: {$from} -> {$toStatus}");
        }
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'sub_order_id' => null,
            'from_status' => $from,
            'to_status' => $toStatus,
            'notes' => $notes,
        ]);
    }

    public static function recordSubOrderTransition(SubOrder $subOrder, string $toStatus, ?string $notes = null): void
    {
        $from = $subOrder->getRawOriginal('status') ?? $subOrder->status;
        if (! OrderState::canTransitionSubOrder($from, $toStatus)) {
            throw new InvalidArgumentException("Invalid sub_order transition: {$from} -> {$toStatus}");
        }
        OrderStatusHistory::query()->create([
            'order_id' => $subOrder->order_id,
            'sub_order_id' => $subOrder->id,
            'from_status' => $from,
            'to_status' => $toStatus,
            'notes' => $notes,
        ]);
    }
}
