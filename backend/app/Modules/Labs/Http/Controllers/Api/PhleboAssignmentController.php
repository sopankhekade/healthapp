<?php

namespace App\Modules\Labs\Http\Controllers\Api;

use App\Modules\Labs\Events\LabSampleCollected;
use App\Modules\Labs\Services\PhleboAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Optional phlebo assignment: assign staff to booking, mark sample collected (complete).
 */
class PhleboAssignmentController extends Controller
{
    public function __construct(private PhleboAssignmentService $phleboService) {}

    /**
     * Assign a phlebo (staff user) to a lab booking.
     */
    public function assign(Request $request): JsonResponse
    {
        $request->validate([
            'lab_booking_id' => 'required|integer|exists:lab_bookings,id',
            'staff_user_id' => 'required|integer|exists:staff_users,id',
        ]);
        $assignment = $this->phleboService->assign(
            (int) $request->input('lab_booking_id'),
            (int) $request->input('staff_user_id')
        );
        return response()->json([
            'message' => 'Phlebo assigned.',
            'data' => ['id' => $assignment->id, 'status' => $assignment->status],
        ], 201);
    }

    /**
     * Mark phlebo assignment as completed (sample collected).
     */
    public function complete(Request $request, int $id): JsonResponse
    {
        $this->phleboService->complete($id);
        $assignment = \App\Modules\Labs\Models\PhleboAssignment::query()->with('labBooking')->findOrFail($id);
        LabSampleCollected::dispatch($assignment->labBooking);
        return response()->json(['message' => 'Sample collected.']);
    }

    /**
     * Cancel a phlebo assignment.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $this->phleboService->cancel($id);
        return response()->json(['message' => 'Assignment cancelled.']);
    }
}
