<?php

namespace App\Modules\Prescription\Services;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\OrderState;
use App\Modules\Prescription\Events\PrescriptionUploaded;
use App\Modules\Prescription\Jobs\CreateRxReviewRequestJob;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\RxReviewRequest;
use App\Support\Services\AuditLogger;
use App\Support\Services\S3\PrescriptionS3Service;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PrescriptionUploadService
{
    public function __construct(
        private PrescriptionS3Service $s3
    ) {}

    public function upload(UploadedFile $file, int $userId, int $orderId, ?string $actorType = 'user', ?int $actorId = null): Prescription
    {
        $order = Order::query()->where('id', $orderId)->where('user_id', $userId)->firstOrFail();

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        $mime = $file->getMimeType();
        if (! in_array($mime, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid file type. Allowed: image (jpeg, png, webp) or PDF.');
        }

        return DB::transaction(function () use ($file, $userId, $orderId, $order, $actorType, $actorId) {
            $meta = $this->s3->upload($file, $userId, $orderId);
            $prescription = Prescription::query()->create([
                'user_id' => $userId,
                'order_id' => $orderId,
                's3_key' => $meta['s3_key'],
                'mime_type' => $meta['mime_type'],
                'status' => Prescription::STATUS_UPLOADED,
            ]);

            AuditLogger::log(
                'prescription.uploaded',
                'prescription',
                $prescription->id,
                null,
                ['order_id' => $orderId, 's3_key' => $meta['s3_key']],
                $actorType,
                $actorId,
                $userId
            );

            PrescriptionUploaded::dispatch($prescription);

            // Queue job to create rx_review_request(s) for pharmacist/staff
            CreateRxReviewRequestJob::dispatch($prescription);

            // Move order to RX_UNDER_REVIEW when prescription is uploaded
            if ($order->canTransitionTo(OrderState::RX_UNDER_REVIEW)) {
                $order->transitionsTo(OrderState::RX_UNDER_REVIEW, 'Prescription uploaded; awaiting review');
                foreach ($order->subOrders as $subOrder) {
                    if ($subOrder->canTransitionTo(OrderState::RX_UNDER_REVIEW)) {
                        $subOrder->transitionsTo(OrderState::RX_UNDER_REVIEW, 'Prescription uploaded');
                    }
                }
            }

            return $prescription->fresh();
        });
    }
}
