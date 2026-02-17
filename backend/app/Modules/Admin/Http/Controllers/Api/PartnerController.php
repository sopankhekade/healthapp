<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Approve/suspend pharmacy and lab partners.
 */
class PartnerController extends Controller
{
    public function listPharmacies(Request $request): JsonResponse
    {
        $query = DB::table('pharmacies')->whereNull('deleted_at')->orderBy('name');
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('city_id')) {
            $query->where('city_id', $request->input('city_id'));
        }
        $page = $request->input('per_page', 15);
        $items = $query->paginate($page);
        return response()->json(['data' => $items->items(), 'meta' => ['total' => $items->total(), 'current_page' => $items->currentPage()]]);
    }

    public function updatePharmacyStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => 'required|in:approved,suspended,pending']);
        $updated = DB::table('pharmacies')->where('id', $id)->whereNull('deleted_at')->update([
            'status' => $request->input('status'),
            'approved_at' => $request->input('status') === 'approved' ? now() : null,
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            abort(404, 'Pharmacy not found');
        }
        return response()->json(['message' => 'Pharmacy status updated']);
    }

    public function listLabs(Request $request): JsonResponse
    {
        $query = DB::table('labs')->whereNull('deleted_at')->orderBy('name');
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->has('city_id')) {
            $query->where('city_id', $request->input('city_id'));
        }
        $items = $query->paginate($request->input('per_page', 15));
        return response()->json(['data' => $items->items(), 'meta' => ['total' => $items->total(), 'current_page' => $items->currentPage()]]);
    }

    public function updateLabStatus(Request $request, int $id): JsonResponse
    {
        $request->validate(['status' => 'required|in:approved,suspended,pending']);
        $updated = DB::table('labs')->where('id', $id)->whereNull('deleted_at')->update([
            'status' => $request->input('status'),
            'approved_at' => $request->input('status') === 'approved' ? now() : null,
            'updated_at' => now(),
        ]);
        if ($updated === 0) {
            abort(404, 'Lab not found');
        }
        return response()->json(['message' => 'Lab status updated']);
    }
}
