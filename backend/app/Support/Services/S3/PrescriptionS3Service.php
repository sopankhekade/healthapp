<?php

namespace App\Support\Services\S3;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Store prescription files in S3 private bucket; generate short-lived signed URLs.
 * Key pattern: prescriptions/{user_id}/{order_id?}/{uuid}.{ext}
 */
final class PrescriptionS3Service
{
    private const PREFIX = 'prescriptions';
    private const SIGNED_URL_TTL_MINUTES = 15;

    public function __construct(
        private string $disk = 's3',
        private string $bucket = ''
    ) {
        $this->bucket = $bucket ?: (string) config('filesystems.disks.s3.bucket');
    }

    public function upload(
        UploadedFile $file,
        int $userId,
        ?int $orderId = null
    ): array {
        $ext = $file->getClientOriginalExtension() ?: $this->guessExtension($file->getMimeType());
        $uuid = Str::uuid()->toString();
        $key = $this->buildKey($userId, $orderId, $uuid, $ext);

        $path = Storage::disk($this->disk)->putFileAs(
            dirname($key),
            $file,
            basename($key),
            ['visibility' => 'private']
        );

        return [
            's3_key' => $path,
            'mime_type' => $file->getMimeType(),
        ];
    }

    /**
     * Generate a temporary signed URL for preview (GET). TTL default 15 min.
     */
    public function signedUrl(string $s3Key, int $ttlMinutes = self::SIGNED_URL_TTL_MINUTES): array
    {
        $expires = now()->addMinutes($ttlMinutes);
        $url = Storage::disk($this->disk)->temporaryUrl($s3Key, $expires);

        return [
            'url' => $url,
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    private function buildKey(int $userId, ?int $orderId, string $uuid, string $ext): string
    {
        $parts = [self::PREFIX, (string) $userId];
        if ($orderId !== null) {
            $parts[] = (string) $orderId;
        }
        $parts[] = $uuid . '.' . $ext;
        return implode('/', $parts);
    }

    private function guessExtension(?string $mime): string
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }
}
