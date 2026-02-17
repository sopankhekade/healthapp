<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use App\Modules\Admin\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class CouponController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Coupon::query();
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        $coupons = $query->orderByDesc('created_at')->paginate($request->input('per_page', 15));
        return response()->json(['data' => $coupons->items(), 'meta' => ['total' => $coupons->total(), 'current_page' => $coupons->currentPage()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:coupons,code',
            'type' => 'required|in:fixed,percent',
            'value' => 'required|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_active' => 'boolean',
        ]);
        $data['is_active'] = $data['is_active'] ?? true;
        $coupon = Coupon::query()->create($data);
        return response()->json(['data' => $coupon], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $coupon = Coupon::query()->findOrFail($id);
        $data = $request->validate([
            'code' => 'sometimes|string|max:50|unique:coupons,code,' . $id,
            'type' => 'sometimes|in:fixed,percent',
            'value' => 'sometimes|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'max_uses' => 'nullable|integer|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'is_active' => 'boolean',
        ]);
        $coupon->update($data);
        return response()->json(['data' => $coupon->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        Coupon::query()->findOrFail($id)->delete();
        return response()->json(['message' => 'Coupon deleted']);
    }
}
