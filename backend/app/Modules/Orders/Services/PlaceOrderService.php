<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\OrderRoutingInterface;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use App\Modules\Orders\Models\SubOrder;
use App\Modules\Orders\OrderState;
use App\Modules\Orders\OrderStateMachine;
use Illuminate\Support\Facades\DB;

class PlaceOrderService
{
    public function __construct(
        private OrderRoutingInterface $routing,
        private InventoryReservationService $reservations
    ) {}

    /**
     * Create order (DRAFT), sub_orders, order_items, reserve inventory, transition to PAYMENT_PENDING.
     *
     * @param  array<int, array{ product_id: int, pharmacy_inventory_batch_id: int, qty: int, price: float, name: string }>  $cartItems
     */
    public function place(
        int $userId,
        int $addressId,
        int $cityId,
        int $pincodeId,
        array $cartItems
    ): Order {
        if (empty($cartItems)) {
            throw new \InvalidArgumentException('Cart is empty');
        }

        $routed = $this->routing->route($cityId, $pincodeId, $cartItems);
        if (empty($routed)) {
            throw new \RuntimeException('No pharmacy could fulfill the order for this pincode');
        }

        return DB::transaction(function () use ($userId, $addressId, $cityId, $routed) {
            $orderNumber = 'ORD-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));
            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'address_id' => $addressId,
                'city_id' => $cityId,
                'status' => OrderState::DRAFT,
                'subtotal' => 0,
                'shipping_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'currency' => 'INR',
            ]);

            $orderSubtotal = 0;
            $seq = 0;
            foreach ($routed as $pharmacyId => $group) {
                $seq++;
                $subOrderNumber = 'SUB-' . $order->id . '-' . $seq;
                $subOrder = SubOrder::query()->create([
                    'order_id' => $order->id,
                    'partner_type' => 'pharmacy',
                    'pharmacy_id' => $pharmacyId,
                    'lab_id' => null,
                    'sub_order_number' => $subOrderNumber,
                    'status' => OrderState::DRAFT,
                    'subtotal' => 0,
                    'shipping_amount' => 0,
                    'total_amount' => 0,
                ]);

                $subTotal = 0;
                foreach ($group['items'] as $item) {
                    $qty = (int) $item['qty'];
                    $unitPrice = (float) $item['unit_price'];
                    $totalPrice = $qty * $unitPrice;
                    OrderItem::query()->create([
                        'sub_order_id' => $subOrder->id,
                        'product_id' => $item['product_id'],
                        'pharmacy_inventory_batch_id' => $item['pharmacy_inventory_batch_id'],
                        'item_type' => 'product',
                        'item_id' => null,
                        'name' => $item['name'],
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                        'total_price' => $totalPrice,
                    ]);
                    $subTotal += $totalPrice;
                }
                $subOrder->update(['subtotal' => $subTotal, 'total_amount' => $subTotal]);
                $orderSubtotal += $subTotal;

                $reservationItems = array_map(fn ($i) => [
                    'pharmacy_inventory_batch_id' => $i['pharmacy_inventory_batch_id'],
                    'qty' => $i['qty'],
                ], $group['items']);
                $this->reservations->reserve($order, $subOrder, $reservationItems);
            }

            $order->update([
                'subtotal' => $orderSubtotal,
                'total_amount' => $orderSubtotal,
            ]);

            $order->transitionsTo(OrderState::PAYMENT_PENDING, 'Checkout: awaiting payment');
            foreach ($order->subOrders as $so) {
                $so->transitionsTo(OrderState::PAYMENT_PENDING, 'Awaiting payment');
            }

            return $order->fresh(['subOrders', 'subOrders.items']);
        });
    }
}
