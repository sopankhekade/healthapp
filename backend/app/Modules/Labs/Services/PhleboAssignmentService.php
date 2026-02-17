<?php

namespace App\Modules\Labs\Services;

use App\Modules\Labs\Models\LabBooking;
use App\Modules\Labs\Models\PhleboAssignment;

/**
 * Optional phlebo assignment: assign staff to a booking, complete, or cancel.
 */
class PhleboAssignmentService
{
    public function assign(int $labBookingId, int $staffUserId): PhleboAssignment
    {
        $booking = LabBooking::query()->findOrFail($labBookingId);
        if ($booking->status === LabBooking::STATUS_CANCELLED) {
            throw new \RuntimeException('Cannot assign phlebo to a cancelled booking.');
        }

        $existing = PhleboAssignment::query()
            ->where('lab_booking_id', $labBookingId)
            ->whereIn('status', [PhleboAssignment::STATUS_ASSIGNED])
            ->first();
        if ($existing) {
            throw new \RuntimeException('A phlebo is already assigned to this booking.');
        }

        return PhleboAssignment::query()->create([
            'lab_booking_id' => $labBookingId,
            'staff_user_id' => $staffUserId,
            'status' => PhleboAssignment::STATUS_ASSIGNED,
        ]);
    }

    public function complete(int $assignmentId): void
    {
        $assignment = PhleboAssignment::query()->findOrFail($assignmentId);
        if ($assignment->status !== PhleboAssignment::STATUS_ASSIGNED) {
            throw new \RuntimeException('Assignment is not in assigned state.');
        }
        $assignment->update(['status' => PhleboAssignment::STATUS_COMPLETED, 'completed_at' => now()]);
        $assignment->labBooking->update(['status' => LabBooking::STATUS_SAMPLE_COLLECTED]);
    }

    public function cancel(int $assignmentId): void
    {
        $assignment = PhleboAssignment::query()->findOrFail($assignmentId);
        $assignment->update(['status' => PhleboAssignment::STATUS_CANCELLED]);
    }
}
