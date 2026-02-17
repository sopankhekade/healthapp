<?php

namespace App\Modules\Cart\Services;

use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;

class CartService
{
    public function getOrCreateCart(int $userId, ?int $cityId = null, ?int $pincodeId = null): Cart
    {
        $cart = Cart::query()->where('user_id', $userId)->first();
        if (! $cart) {
            $cart = Cart::query()->create([
                'user_id' => $userId,
                'city_id' => $cityId,
                'pincode_id' => $pincodeId,
            ]);
        }
        if ($cityId !== null) {
            $cart->update(['city_id' => $cityId, 'pincode_id' => $pincodeId]);
        }
        return $cart->load('items');
    }

    public function addItem(int $userId, int $productId, int $qty, ?int $pharmacyInventoryBatchId = null, ?int $pharmacyId = null): CartItem
    {
        $cart = $this->getOrCreateCart($userId);
        $product = Product::query()->active()->findOrFail($productId);

        if ($pharmacyInventoryBatchId) {
            $batch = DB::table('pharmacy_inventory_batches')
                ->where('id', $pharmacyInventoryBatchId)
                ->where('product_id', $productId)
                ->where('qty', '>=', $qty)
                ->where('expiry_date', '>', now())
                ->whereNull('deleted_at')
                ->first();
            if (! $batch) {
                throw new \RuntimeException('Invalid or insufficient batch');
            }
            $pharmacyId = $pharmacyId ?? $batch->pharmacy_id;
            $price = (float) $batch->sale_price;
        } else {
            $batch = DB::table('pharmacy_inventory_batches')
                ->where('product_id', $productId)
                ->where('qty', '>=', $qty)
                ->where('expiry_date', '>', now())
                ->whereNull('deleted_at')
                ->orderBy('sale_price')
                ->first();
            if (! $batch) {
                throw new \RuntimeException('Product out of stock');
            }
            $pharmacyInventoryBatchId = $batch->id;
            $pharmacyId = $batch->pharmacy_id;
            $price = (float) $batch->sale_price;
        }

        $existing = CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('product_id', $productId)
            ->where('pharmacy_id', $pharmacyId)
            ->first();

        if ($existing) {
            $existing->update(['qty' => $existing->qty + $qty, 'price' => $price]);
            return $existing->fresh();
        }

        return CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $productId,
            'pharmacy_inventory_batch_id' => $pharmacyInventoryBatchId,
            'pharmacy_id' => $pharmacyId,
            'qty' => $qty,
            'price' => $price,
        ]);
    }

    public function updateItem(int $userId, int $cartItemId, int $qty): CartItem
    {
        $cart = $this->getOrCreateCart($userId);
        $item = CartItem::query()->where('cart_id', $cart->id)->findOrFail($cartItemId);
        if ($qty <= 0) {
            $item->delete();
            throw new \RuntimeException('Use remove to delete item');
        }
        $item->update(['qty' => $qty]);
        return $item->fresh();
    }

    public function removeItem(int $userId, int $cartItemId): void
    {
        $cart = $this->getOrCreateCart($userId);
        CartItem::query()->where('cart_id', $cart->id)->where('id', $cartItemId)->delete();
    }

    /**
     * Return cart items as array for OrderRoutingInterface.
     *
     * @return array<int, array{ product_id: int, pharmacy_inventory_batch_id: int, pharmacy_id: int, qty: int, price: float, name: string }>
     */
    public function getCartItemsForCheckout(int $userId): array
    {
        $cart = $this->getOrCreateCart($userId);
        $items = $cart->items()->with('cart')->get();
        $productIds = $items->pluck('product_id')->unique()->all();
        $products = Product::query()->whereIn('id', $productIds)->get()->keyBy('id');

        $out = [];
        foreach ($items as $item) {
            $out[] = [
                'product_id' => $item->product_id,
                'pharmacy_inventory_batch_id' => $item->pharmacy_inventory_batch_id,
                'pharmacy_id' => $item->pharmacy_id,
                'qty' => (int) $item->qty,
                'price' => (float) $item->price,
                'name' => $products->get($item->product_id)?->name ?? 'Product',
            ];
        }
        return $out;
    }
}
