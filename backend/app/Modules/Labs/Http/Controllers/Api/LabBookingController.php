<?php

namespace App\Modules\Labs\Http\Controllers\Api;

use App\Modules\Labs\Models\LabBooking;
use App\Modules\Labs\Services\LabBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LabBookingController extends Controller
{
    public function __construct(private LabBookingService $bookingService) {}

    /**
     * Create a lab booking (concurrency-safe: transaction + row lock on slot).
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'lab_id' => 'required|integer|exists:labs,id',
            'lab_slot_id' => 'required|integer|exists:lab_slots,id',
            'address_id' => 'nullable|integer|exists:addresses,id',
            'lab_test_ids' => 'nullable|array',
            'lab_test_ids.*' => 'integer|exists:lab_tests,id',
            'lab_package_ids' => 'nullable|array',
            'lab_package_ids.*' => 'integer|exists:lab_packages,id',
            'order_id' => 'nullable|integer|exists:orders,id',
            'sub_order_id' => 'nullable|integer|exists:sub_orders,id',
        ]);

        $user = $request->user();
        $labId = (int) $request->input('lab_id');
        $labSlotId = (int) $request->input('lab_slot_id');
        $addressId = null;
        if ($request->has('address_id')) {
            $addressId = (int) $request->input('address_id');
            $exists = \Illuminate\Support\Facades\DB::table('addresses')->where('id', $addressId)->where('user_id', $user->id)->exists();
            if (! $exists) {
                return response()->json(['message' => 'Invalid address.'], 422);
            }
        }
        $labTestIds = $request->input('lab_test_ids', []);
        $labPackageIds = $request->input('lab_package_ids', []);
        if (empty($labTestIds) && empty($labPackageIds)) {
            return response()->json(['message' => 'Provide at least one lab_test_ids or lab_package_ids.'], 422);
        }

        $items = $this->bookingService->resolveItems($labId, $labTestIds, $labPackageIds);
        $orderId = $request->has('order_id') ? (int) $request->input('order_id') : null;
        $subOrderId = $request->has('sub_order_id') ? (int) $request->input('sub_order_id') : null;

        $booking = $this->bookingService->createBooking(
            $user->id,
            $labId,
            $labSlotId,
            $addressId,
            $items,
            $orderId,
            $subOrderId
        );

        return response()->json([
            'message' => 'Booking confirmed.',
            'data' => [
                'id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'status' => $booking->status,
                'amount' => (float) $booking->amount,
                'scheduled_date' => $booking->scheduled_date?->toDateString(),
            ],
        ], 201);
    }

    /**
     * List user's bookings.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $bookings = LabBooking::query()
            ->where('user_id', $user->id)
            ->with(['lab', 'labSlot', 'items'])
            ->orderByDesc('created_at')
            ->paginate($request->input('per_page', 10));

        return response()->json([
            'data' => $bookings->getCollection()->map(fn (LabBooking $b) => [
                'id' => $b->id,
                'booking_number' => $b->booking_number,
                'lab_id' => $b->lab_id,
                'status' => $b->status,
                'amount' => (float) $b->amount,
                'scheduled_date' => $b->scheduled_date?->toDateString(),
            ]),
            'meta' => ['current_page' => $bookings->currentPage(), 'total' => $bookings->total()],
        ]);
    }
}
