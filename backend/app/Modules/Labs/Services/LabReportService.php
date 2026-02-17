<?php

namespace App\Modules\Labs\Services;

use App\Modules\Labs\Events\LabResultReady;
use App\Modules\Labs\Models\LabBooking;
use App\Modules\Labs\Models\LabReport;
use App\Support\Services\S3\LabReportS3Service;
use Illuminate\Http\UploadedFile;

/**
 * Upload report to S3, create lab_report record, mark booking report_ready and dispatch notification event.
 */
class LabReportService
{
    public function __construct(
        private LabReportS3Service $s3
    ) {}

    public function uploadReport(
        int $labBookingId,
        int $labId,
        UploadedFile $file,
        ?int $labTestId = null,
        string $reportType = LabReport::REPORT_TYPE_PDF
    ): LabReport {
        $booking = LabBooking::query()->findOrFail($labBookingId);
        if ($booking->lab_id !== $labId) {
            throw new \InvalidArgumentException('Booking does not belong to this lab.');
        }

        $meta = $this->s3->upload($file, $labId, $labBookingId, $labTestId);

        $report = LabReport::query()->create([
            'lab_booking_id' => $labBookingId,
            'lab_test_id' => $labTestId,
            's3_key' => $meta['s3_key'],
            'mime_type' => $meta['mime_type'],
            'report_type' => $reportType,
            'uploaded_at' => now(),
        ]);

        $booking->update(['status' => LabBooking::STATUS_REPORT_READY]);
        LabResultReady::dispatch($booking);

        return $report;
    }
}
