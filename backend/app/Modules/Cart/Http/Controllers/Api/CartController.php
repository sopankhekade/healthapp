<?php

namespace App\Modules\Cart\Http\Controllers\Api;

use App\Modules\Cart\Http\Requests\AddCartItemRequest;
use App\Modules\Cart\Http\Requests\CheckoutRequest;
use App\Modules\Cart\Http\Requests\UpdateCartItemRequest;
use App\Modules\Cart\Services\CartService;
use App\Modules\Orders\Services\PlaceOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CartController extends Controller
{
    public function __construct(
        private CartService $cart,
        private PlaceOrderService $placeOrder
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->cart->getOrCreateCart($request->user()->id);
        $items = $cart->items->map(fn ($i) => [
            'id' => $i->id,
            'product_id' => $i->product_id,
            'pharmacy_inventory_batch_id' => $i->pharmacy_inventory_batch_id,
            'pharmacy_id' => $i->pharmacy_id,
            'qty' => $i->qty,
            'price' => $i->price,
        ])->all();
        return response()->json(['data' => ['items' => $items]]);
    }

    public function addItem(AddCartItemRequest $request): JsonResponse
    {
        $item = $this->cart->addItem(
            $request->user()->id,
            $request->validated('product_id'),
            $request->validated('qty'),
            $request->validated('pharmacy_inventory_batch_id'),
            $request->validated('pharmacy_id')
        );
        return response()->json(['data' => $item], 201);
    }

    public function updateItem(UpdateCartItemRequest $request, int $id): JsonResponse
    {
        $item = $this->cart->updateItem($request->user()->id, $id, $request->validated('qty'));
        return response()->json(['data' => $item]);
    }

    public function removeItem(Request $request, int $id): JsonResponse
    {
        $this->cart->removeItem($request->user()->id, $id);
        return response()->json(['message' => 'Removed']);
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $address = \Illuminate\Support\Facades\DB::table('addresses')
            ->where('id', $request->validated('address_id'))
            ->where('user_id', $request->user()->id)
            ->first();
        if (! $address) {
            return response()->json(['message' => 'Address not found'], 404);
        }

        $cartItems = $this->cart->getCartItemsForCheckout($request->user()->id);
        if (empty($cartItems)) {
            return response()->json(['message' => 'Cart is empty'], 422);
        }

        try {
            $order = $this->placeOrder->place(
                $request->user()->id,
                (int) $address->id,
                (int) $address->city_id,
                (int) $address->pincode_id,
                $cartItems
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'data' => [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'total_amount' => $order->total_amount,
            ],
        ], 201);
    }
}
