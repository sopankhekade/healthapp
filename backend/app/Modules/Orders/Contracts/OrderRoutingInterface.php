<?php

namespace App\Modules\Orders\Contracts;

/**
 * Route cart items to partner(s). Single city: one pharmacy; multi-vendor future: multiple sub_orders.
 */
interface OrderRoutingInterface
{
    /**
     * @return array<int, array{ pharmacy_id: int, items: array<int, array{ product_id: int, pharmacy_inventory_batch_id: int, qty: int, unit_price: float, name: string }> }>
     */
    public function route(int $cityId, int $pincodeId, array $cartItems): array;
}
