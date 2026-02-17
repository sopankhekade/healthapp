<?php

namespace App\Modules\Prescription\Http\Controllers\Api;

use App\Modules\Prescription\Models\RxReviewRequest;
use App\Modules\Prescription\Services\PrescriptionAccessService;
use App\Modules\Prescription\Services\PrescriptionReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Pharmacist/staff: approve, reject, or request reupload for a prescription review request.
 */
class RxReviewController extends Controller
{
    public function __construct(
        private PrescriptionReviewService $reviewService,
        private PrescriptionAccessService $accessService
    ) {}

    /**
     * List pending rx review requests (for pharmacist/staff queue).
     */
    public function index(Request $request): JsonResponse
    {
        $query = RxReviewRequest::query()
            ->with(['prescription', 'prescription.order', 'subOrder'])
            ->where('status', RxReviewRequest::STATUS_PENDING);

        $pharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        if ($pharmacyId !== null) {
            $query->where(function ($q) use ($pharmacyId) {
                $q->where('pharmacy_id', $pharmacyId)->orWhereNull('pharmacy_id');
            });
        }

        $items = $query->orderBy('created_at')->limit(100)->get();

        return response()->json([
            'data' => $items->map(fn (RxReviewRequest $r) => [
                'id' => $r->id,
                'prescription_id' => $r->prescription_id,
                'order_id' => $r->prescription?->order_id,
                'status' => $r->status,
                'created_at' => $r->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Get signed URL to preview prescription (for pharmacist/staff).
     */
    public function preview(Request $request, int $id): JsonResponse
    {
        $rxRequest = RxReviewRequest::query()->with('prescription')->findOrFail($id);
        $prescription = $rxRequest->prescription;
        $staffUserId = $request->attributes->get('staff_user_id');
        $vendorPharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        $actorType = $vendorPharmacyId ? 'vendor' : 'staff';
        $actorId = $vendorPharmacyId ?? $staffUserId;

        $pharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        if ($pharmacyId !== null && $rxRequest->pharmacy_id !== null && (int) $rxRequest->pharmacy_id !== (int) $pharmacyId) {
            abort(403, 'Not authorized to view this prescription.');
        }

        $result = $this->accessService->signedUrl($prescription, 15, $actorType, $actorId);

        return response()->json($result);
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $rxRequest = RxReviewRequest::query()->with('prescription')->findOrFail($id);
        $user = $request->user();
        $staffUserId = $request->attributes->get('staff_user_id');
        $vendorPharmacyId = $request->attributes->get('vendor_pharmacy_id');
        $actorType = $vendorPharmacyId ? 'vendor' : 'staff';
        $actorId = $vendorPharmacyId ?? $staffUserId ?? $user->id;

        $pharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        if ($pharmacyId !== null && $rxRequest->pharmacy_id !== null && (int) $rxRequest->pharmacy_id !== (int) $pharmacyId) {
            abort(403, 'Not authorized to review this request.');
        }

        $this->reviewService->approve($rxRequest, $user->id, $actorType, $actorId);

        return response()->json(['message' => 'Prescription approved. Order confirmed.']);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:1000']);
        $rxRequest = RxReviewRequest::query()->with('prescription')->findOrFail($id);
        $user = $request->user();
        $staffUserId = $request->attributes->get('staff_user_id');
        $vendorPharmacyId = $request->attributes->get('vendor_pharmacy_id');
        $actorType = $vendorPharmacyId ? 'vendor' : 'staff';
        $actorId = $vendorPharmacyId ?? $staffUserId ?? $user->id;

        $pharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        if ($pharmacyId !== null && $rxRequest->pharmacy_id !== null && (int) $rxRequest->pharmacy_id !== (int) $pharmacyId) {
            abort(403, 'Not authorized to review this request.');
        }

        $this->reviewService->reject($rxRequest, $user->id, $request->input('reason'), $actorType, $actorId);

        return response()->json(['message' => 'Prescription rejected. Order cancelled.']);
    }

    public function requestReupload(Request $request, int $id): JsonResponse
    {
        $request->validate(['notes' => 'nullable|string|max:1000']);
        $rxRequest = RxReviewRequest::query()->with('prescription')->findOrFail($id);
        $user = $request->user();
        $staffUserId = $request->attributes->get('staff_user_id');
        $vendorPharmacyId = $request->attributes->get('vendor_pharmacy_id');
        $actorType = $vendorPharmacyId ? 'vendor' : 'staff';
        $actorId = $vendorPharmacyId ?? $staffUserId ?? $user->id;

        $pharmacyId = $request->attributes->get('vendor_pharmacy_id') ?? $request->attributes->get('staff_pharmacy_id');
        if ($pharmacyId !== null && $rxRequest->pharmacy_id !== null && (int) $rxRequest->pharmacy_id !== (int) $pharmacyId) {
            abort(403, 'Not authorized to review this request.');
        }

        $this->reviewService->requestReupload($rxRequest, $user->id, $request->input('notes'), $actorType, $actorId);

        return response()->json(['message' => 'Re-upload requested. User can upload a new prescription.']);
    }
}
