<?php

namespace App\Support\Services\S3;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Store lab report files in S3 private; key pattern: lab_reports/{lab_id}/{booking_id}/{uuid}.{ext}
 */
final class LabReportS3Service
{
    private const PREFIX = 'lab_reports';
    private const SIGNED_URL_TTL_MINUTES = 15;

    public function __construct(private string $disk = 's3') {}

    public function upload(UploadedFile $file, int $labId, int $labBookingId, ?int $labTestId = null): array
    {
        $ext = $file->getClientOriginalExtension() ?: $this->guessExtension($file->getMimeType());
        $uuid = Str::uuid()->toString();
        $key = self::PREFIX . '/' . $labId . '/' . $labBookingId . '/' . $uuid . '.' . $ext;

        Storage::disk($this->disk)->putFileAs(
            dirname($key),
            $file,
            basename($key),
            ['visibility' => 'private']
        );

        return [
            's3_key' => $key,
            'mime_type' => $file->getMimeType(),
        ];
    }

    public function signedUrl(string $s3Key, int $ttlMinutes = self::SIGNED_URL_TTL_MINUTES): array
    {
        $expires = now()->addMinutes($ttlMinutes);
        $url = Storage::disk($this->disk)->temporaryUrl($s3Key, $expires);
        return [
            'url' => $url,
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    private function guessExtension(?string $mime): string
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }
}
