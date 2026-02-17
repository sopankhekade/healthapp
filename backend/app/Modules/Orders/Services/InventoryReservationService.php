<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Models\InventoryReservation;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\SubOrder;
use Illuminate\Support\Facades\DB;

class InventoryReservationService
{
    /**
     * Reserve qty for each item. Creates reservation rows; available = batch.qty - sum(reserved).
     * Commit later decrements batch qty.
     */
    public function reserve(Order $order, SubOrder $subOrder, array $items): void
    {
        foreach ($items as $item) {
            $batchId = (int) $item['pharmacy_inventory_batch_id'];
            $qty = (int) ($item['qty_reserved'] ?? $item['qty'] ?? 0);
            $batch = DB::table('pharmacy_inventory_batches')->where('id', $batchId)->whereNull('deleted_at')->first();
            if (!$batch || (int) $batch->qty < $qty) {
                throw new \RuntimeException("Insufficient stock for batch {$batchId}");
            }
            $alreadyReserved = (int) InventoryReservation::query()
                ->where('pharmacy_inventory_batch_id', $batchId)
                ->where('status', InventoryReservation::STATUS_RESERVED)
                ->sum('qty_reserved');
            $available = (int) $batch->qty - $alreadyReserved;
            if ($available < $qty) {
                throw new \RuntimeException("Insufficient stock for batch {$batchId} (reserved by others)");
            }
            InventoryReservation::query()->create([
                'order_id' => $order->id,
                'sub_order_id' => $subOrder->id,
                'pharmacy_inventory_batch_id' => $batchId,
                'qty_reserved' => $qty,
                'status' => InventoryReservation::STATUS_RESERVED,
            ]);
        }
    }

    /**
     * Commit reservations: decrement batch qty, mark reservation committed.
     */
    public function commitForSubOrder(SubOrder $subOrder): void
    {
        $reservations = InventoryReservation::query()
            ->where('sub_order_id', $subOrder->id)
            ->where('status', InventoryReservation::STATUS_RESERVED)
            ->get();

        foreach ($reservations as $res) {
            $updated = DB::table('pharmacy_inventory_batches')
                ->where('id', $res->pharmacy_inventory_batch_id)
                ->where('qty', '>=', $res->qty_reserved)
                ->whereNull('deleted_at')
                ->update(['qty' => DB::raw('qty - ' . (int) $res->qty_reserved)]);
            if ($updated === 0) {
                throw new \RuntimeException("Cannot commit reservation: insufficient batch qty");
            }
            $res->update(['status' => InventoryReservation::STATUS_COMMITTED]);
        }
    }

    /**
     * Release reservations: mark released, do not restore qty (reserved qty was never decremented).
     * If you had decremented on reserve, you would add qty back here.
     */
    public function releaseForOrder(Order $order): void
    {
        InventoryReservation::query()
            ->where('order_id', $order->id)
            ->where('status', InventoryReservation::STATUS_RESERVED)
            ->update([
                'status' => InventoryReservation::STATUS_RELEASED,
                'released_at' => now(),
            ]);
    }
}
