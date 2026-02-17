<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use App\Modules\Admin\Models\City;
use App\Modules\Admin\Models\Pincode;
use App\Modules\Admin\Models\ServiceabilityRule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ServiceabilityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ServiceabilityRule::query()->with(['city', 'pincode']);
        if ($request->has('city_id')) {
            $query->where('city_id', $request->input('city_id'));
        }
        if ($request->has('pincode_id')) {
            $query->where('pincode_id', $request->input('pincode_id'));
        }
        if ($request->has('rule_type')) {
            $query->where('rule_type', $request->input('rule_type'));
        }
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        $rules = $query->orderBy('city_id')->orderBy('pincode_id')->paginate($request->input('per_page', 15));
        return response()->json(['data' => $rules->items(), 'meta' => ['total' => $rules->total(), 'current_page' => $rules->currentPage()]]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'city_id' => 'required|exists:cities,id',
            'pincode_id' => 'nullable|exists:pincodes,id',
            'rule_type' => 'required|string|max:50',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);
        $data['is_active'] = $data['is_active'] ?? true;
        $rule = ServiceabilityRule::query()->create($data);
        return response()->json(['data' => $rule->load(['city', 'pincode'])], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $rule = ServiceabilityRule::query()->findOrFail($id);
        $data = $request->validate([
            'city_id' => 'sometimes|exists:cities,id',
            'pincode_id' => 'nullable|exists:pincodes,id',
            'rule_type' => 'sometimes|string|max:50',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
        ]);
        $rule->update($data);
        return response()->json(['data' => $rule->fresh(['city', 'pincode'])]);
    }

    public function destroy(int $id): JsonResponse
    {
        $rule = ServiceabilityRule::query()->findOrFail($id);
        $rule->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function cities(): JsonResponse
    {
        $cities = City::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);
        return response()->json(['data' => $cities]);
    }

    public function pincodes(Request $request): JsonResponse
    {
        $query = Pincode::query()->where('is_active', true);
        if ($request->has('city_id')) {
            $query->where('city_id', $request->input('city_id'));
        }
        $pincodes = $query->orderBy('pincode')->get(['id', 'city_id', 'pincode', 'area']);
        return response()->json(['data' => $pincodes]);
    }
}
