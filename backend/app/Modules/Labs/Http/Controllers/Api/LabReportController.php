<?php

namespace App\Modules\Labs\Http\Controllers\Api;

use App\Modules\Labs\Models\LabBooking;
use App\Modules\Labs\Models\LabReport;
use App\Modules\Labs\Services\LabReportService;
use App\Support\Services\S3\LabReportS3Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Upload report to S3, mark booking report_ready, and trigger notifications.
 * Signed URL for user to download report.
 */
class LabReportController extends Controller
{
    public function __construct(
        private LabReportService $reportService,
        private LabReportS3Service $s3
    ) {}

    /**
     * Upload a report file (lab staff/vendor). Marks booking as report_ready and dispatches LabResultReady.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'lab_booking_id' => 'required|integer|exists:lab_bookings,id',
            'lab_id' => 'required|integer|exists:labs,id',
            'file' => 'required|file|mimes:pdf,jpeg,jpg,png|max:20480',
            'lab_test_id' => 'nullable|integer|exists:lab_tests,id',
            'report_type' => 'nullable|in:pdf,image',
        ]);

        $file = $request->file('file');
        $reportType = $request->input('report_type', LabReport::REPORT_TYPE_PDF);
        $report = $this->reportService->uploadReport(
            (int) $request->input('lab_booking_id'),
            (int) $request->input('lab_id'),
            $file,
            $request->has('lab_test_id') ? (int) $request->input('lab_test_id') : null,
            $reportType
        );

        return response()->json([
            'message' => 'Report uploaded. Booking marked as report ready.',
            'data' => ['report_id' => $report->id],
        ], 201);
    }

    /**
     * Get signed URL to download/view a report (user: own booking; lab: own lab).
     */
    public function access(Request $request, int $id): JsonResponse
    {
        $report = LabReport::query()->with('labBooking')->findOrFail($id);
        $user = $request->user();

        if ($report->labBooking->user_id !== $user->id) {
            abort(403, 'Not authorized to access this report.');
        }

        $result = $this->s3->signedUrl($report->s3_key);
        return response()->json($result);
    }
}
