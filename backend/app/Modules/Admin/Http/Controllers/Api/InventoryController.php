<?php

namespace App\Modules\Admin\Http\Controllers\Api;

use App\Modules\Admin\Services\InventoryUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(private InventoryUploadService $uploadService) {}

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'pharmacy_id' => 'required|exists:pharmacies,id',
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);
        $result = $this->uploadService->processCsv($request->file('file'), (int) $request->input('pharmacy_id'));
        return response()->json([
            'message' => 'Upload processed',
            'created' => $result['created'],
            'updated' => $result['updated'],
            'errors' => $result['errors'],
        ]);
    }

    public function updateBatch(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'expiry_date' => 'sometimes|date',
            'qty' => 'sometimes|integer|min:0',
            'mrp' => 'sometimes|numeric|min:0',
            'sale_price' => 'sometimes|numeric|min:0',
        ]);
        $updated = DB::table('pharmacy_inventory_batches')->where('id', $id)->whereNull('deleted_at')->update(array_merge($data, ['updated_at' => now()]));
        if ($updated === 0) {
            abort(404, 'Batch not found');
        }
        return response()->json(['message' => 'Batch updated']);
    }
}
