<?php

namespace App\Modules\Orders\Services;

use App\Modules\Orders\Contracts\OrderRoutingInterface;
use Illuminate\Support\Facades\DB;

class SinglePharmacyOrderRouting implements OrderRoutingInterface
{
    /**
     * Group by pharmacy from cart; or pick one pharmacy that has stock for all items in pincode.
     * Returns [ pharmacy_id => [ 'pharmacy_id' => id, 'items' => [...] ], ... ].
     *
     * @inheritdoc
     */
    public function route(int $cityId, int $pincodeId, array $cartItems): array
    {
        if (empty($cartItems)) {
            return [];
        }

        $normalized = [];
        foreach ($cartItems as $item) {
            $batchId = isset($item['pharmacy_inventory_batch_id']) ? (int) $item['pharmacy_inventory_batch_id'] : null;
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 1);
            $price = isset($item['price']) ? (float) $item['price'] : null;
            $name = $item['name'] ?? 'Product';
            $normalized[] = compact('batchId', 'productId', 'qty', 'price', 'name');
        }

        $withBatch = array_filter($normalized, fn ($n) => $n['batchId'] > 0);
        if (count($withBatch) === count($normalized)) {
            $byPharmacy = [];
            foreach ($withBatch as $n) {
                $b = DB::table('pharmacy_inventory_batches as pib')
                    ->join('pharmacy_coverage_pincodes as pcp', 'pcp.pharmacy_id', '=', 'pib.pharmacy_id')
                    ->where('pib.id', $n['batchId'])
                    ->where('pcp.pincode_id', $pincodeId)
                    ->where('pib.qty', '>=', $n['qty'])
                    ->where('pib.expiry_date', '>', now())
                    ->whereNull('pib.deleted_at')
                    ->select('pib.pharmacy_id', 'pib.product_id', 'pib.sale_price', 'pib.qty')
                    ->first();
                if (!$b) {
                    return [];
                }
                $pid = (int) $b->pharmacy_id;
                if (!isset($byPharmacy[$pid])) {
                    $byPharmacy[$pid] = ['pharmacy_id' => $pid, 'items' => []];
                }
                $byPharmacy[$pid]['items'][] = [
                    'product_id' => (int) $b->product_id,
                    'pharmacy_inventory_batch_id' => $n['batchId'],
                    'qty' => $n['qty'],
                    'unit_price' => $n['price'] ?? (float) $b->sale_price,
                    'name' => $n['name'],
                ];
            }
            return $byPharmacy;
        }

        $productIds = array_unique(array_filter(array_column($normalized, 'productId')));
        if (empty($productIds)) {
            return [];
        }
        $pharmacies = DB::table('pharmacy_inventory_batches as pib')
            ->join('pharmacy_coverage_pincodes as pcp', 'pcp.pharmacy_id', '=', 'pib.pharmacy_id')
            ->where('pcp.pincode_id', $pincodeId)
            ->whereIn('pib.product_id', $productIds)
            ->where('pib.qty', '>=', 1)
            ->where('pib.expiry_date', '>', now())
            ->whereNull('pib.deleted_at')
            ->select('pib.pharmacy_id', 'pib.id as batch_id', 'pib.product_id', 'pib.sale_price', 'pib.qty')
            ->get()
            ->groupBy('pharmacy_id');

        foreach ($pharmacies as $pharmacyId => $batches) {
            $byProduct = $batches->keyBy('product_id');
            if ($byProduct->count() < count($productIds)) {
                continue;
            }
            $items = [];
            foreach ($normalized as $n) {
                $b = $byProduct->get($n['productId']);
                if (!$b || (int) $b->qty < $n['qty']) {
                    continue 2;
                }
                $items[] = [
                    'product_id' => (int) $n['productId'],
                    'pharmacy_inventory_batch_id' => (int) $b->batch_id,
                    'qty' => $n['qty'],
                    'unit_price' => $n['price'] ?? (float) $b->sale_price,
                    'name' => $n['name'],
                ];
            }
            if (count($items) === count($normalized)) {
                return [(int) $pharmacyId => ['pharmacy_id' => (int) $pharmacyId, 'items' => $items]];
            }
        }
        return [];
    }
}
