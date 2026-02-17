<?php

namespace App\Modules\Prescription\Services;

use App\Modules\Orders\OrderState;
use App\Modules\Prescription\Events\PrescriptionRejected;
use App\Modules\Prescription\Events\PrescriptionReuploadRequested;
use App\Modules\Prescription\Events\PrescriptionVerified;
use App\Modules\Prescription\Models\RxReviewAction;
use App\Modules\Prescription\Models\RxReviewRequest;
use App\Support\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class PrescriptionReviewService
{
    public function approve(RxReviewRequest $request, int $reviewerUserId, ?string $actorType = 'staff', ?int $actorId = null): void
    {
        if (! $request->isPending()) {
            throw new \InvalidArgumentException('This review request is no longer pending.');
        }

        $prescription = $request->prescription;
        if (! $prescription->canBeReviewed()) {
            throw new \InvalidArgumentException('Prescription cannot be approved in current state.');
        }

        DB::transaction(function () use ($request, $prescription, $reviewerUserId, $actorType, $actorId) {
            RxReviewAction::query()->create([
                'rx_review_request_id' => $request->id,
                'user_id' => $reviewerUserId,
                'action' => RxReviewAction::ACTION_APPROVED,
                'notes' => null,
            ]);
            $request->update(['status' => RxReviewRequest::STATUS_APPROVED, 'reviewed_at' => now()]);
            $prescription->update(['status' => $prescription::STATUS_VERIFIED]);

            $order = $prescription->order;
            if ($order && $order->canTransitionTo(OrderState::CONFIRMED)) {
                $order->transitionsTo(OrderState::CONFIRMED, 'Prescription approved');
                foreach ($order->subOrders as $subOrder) {
                    if ($subOrder->canTransitionTo(OrderState::CONFIRMED)) {
                        $subOrder->transitionsTo(OrderState::CONFIRMED, 'Prescription approved');
                    }
                }
            }

            AuditLogger::log(
                'prescription.approved',
                'rx_review_request',
                $request->id,
                ['status' => 'pending'],
                ['status' => 'approved', 'prescription_id' => $prescription->id],
                $actorType,
                $actorId,
                $reviewerUserId
            );

            PrescriptionVerified::dispatch($prescription, $reviewerUserId);
        });
    }

    public function reject(RxReviewRequest $request, int $reviewerUserId, string $reason, ?string $actorType = 'staff', ?int $actorId = null): void
    {
        if (! $request->isPending()) {
            throw new \InvalidArgumentException('This review request is no longer pending.');
        }

        $prescription = $request->prescription;

        DB::transaction(function () use ($request, $prescription, $reviewerUserId, $reason, $actorType, $actorId) {
            RxReviewAction::query()->create([
                'rx_review_request_id' => $request->id,
                'user_id' => $reviewerUserId,
                'action' => RxReviewAction::ACTION_REJECTED,
                'notes' => $reason,
            ]);
            $request->update(['status' => RxReviewRequest::STATUS_REJECTED, 'reviewed_at' => now()]);
            $prescription->update([
                'status' => $prescription::STATUS_REJECTED,
                'rejection_reason' => $reason,
            ]);

            $order = $prescription->order;
            if ($order && $order->canTransitionTo(OrderState::CANCELLED)) {
                $order->transitionsTo(OrderState::CANCELLED, 'Prescription rejected: ' . $reason);
                foreach ($order->subOrders as $so) {
                    if ($so->canTransitionTo(OrderState::CANCELLED)) {
                        $so->transitionsTo(OrderState::CANCELLED, 'Prescription rejected');
                    }
                }
            }

            AuditLogger::log(
                'prescription.rejected',
                'rx_review_request',
                $request->id,
                ['status' => 'pending'],
                ['status' => 'rejected', 'reason' => $reason],
                $actorType,
                $actorId,
                $reviewerUserId
            );

            PrescriptionRejected::dispatch($prescription, $reviewerUserId, $reason);
        });
    }

    public function requestReupload(RxReviewRequest $request, int $reviewerUserId, ?string $notes = null, ?string $actorType = 'staff', ?int $actorId = null): void
    {
        if (! $request->isPending()) {
            throw new \InvalidArgumentException('This review request is no longer pending.');
        }

        $prescription = $request->prescription;

        DB::transaction(function () use ($request, $prescription, $reviewerUserId, $notes, $actorType, $actorId) {
            RxReviewAction::query()->create([
                'rx_review_request_id' => $request->id,
                'user_id' => $reviewerUserId,
                'action' => RxReviewAction::ACTION_REUPLOAD_REQUESTED,
                'notes' => $notes,
            ]);
            $request->update(['status' => RxReviewRequest::STATUS_REUPLOAD_REQUESTED, 'reviewed_at' => now()]);
            $prescription->update(['status' => $prescription::STATUS_REUPLOAD_REQUESTED]);

            $order = $prescription->order;
            if ($order && $order->canTransitionTo(OrderState::RX_REQUIRED)) {
                $order->transitionsTo(OrderState::RX_REQUIRED, 'Re-upload requested: ' . ($notes ?? ''));
                foreach ($order->subOrders as $so) {
                    if ($so->canTransitionTo(OrderState::RX_REQUIRED)) {
                        $so->transitionsTo(OrderState::RX_REQUIRED, 'Re-upload requested');
                    }
                }
            }

            AuditLogger::log(
                'prescription.reupload_requested',
                'rx_review_request',
                $request->id,
                ['status' => 'pending'],
                ['status' => 'reupload_requested', 'notes' => $notes],
                $actorType,
                $actorId,
                $reviewerUserId
            );

            PrescriptionReuploadRequested::dispatch($prescription, $reviewerUserId, $notes);
        });
    }
}
