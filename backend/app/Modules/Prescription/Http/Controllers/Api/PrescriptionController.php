<?php

namespace App\Modules\Prescription\Http\Controllers\Api;

use App\Modules\Orders\Models\Order;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Services\PrescriptionAccessService;
use App\Modules\Prescription\Services\PrescriptionUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PrescriptionController extends Controller
{
    public function __construct(
        private PrescriptionUploadService $uploadService,
        private PrescriptionAccessService $accessService
    ) {}

    /**
     * Upload prescription file (image or PDF) for an order. Stores in S3 private, creates rx_review_request via queue.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'order_id' => 'required|integer',
            'file' => 'required|file|mimes:jpeg,jpg,png,webp,pdf|max:10240',
        ]);
        $user = $request->user();
        $file = $request->file('file');
        $orderId = (int) $request->input('order_id');

        $order = Order::query()->where('id', $orderId)->where('user_id', $user->id)->firstOrFail();
        $prescription = $this->uploadService->upload($file, $user->id, $orderId, 'user', $user->id);

        return response()->json([
            'message' => 'Prescription uploaded. Under review.',
            'prescription_id' => $prescription->id,
            'order_id' => $orderId,
        ], 201);
    }

    /**
     * Get a short-lived signed URL for preview. Only for order owner (or staff via policy).
     */
    public function access(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $prescription = Prescription::query()->findOrFail($id);

        if ($prescription->user_id !== $user->id) {
            abort(403, 'Not authorized to access this prescription.');
        }

        $result = $this->accessService->signedUrl($prescription, 15, 'user', $user->id);

        return response()->json($result);
    }
}
