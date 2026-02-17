<?php

namespace App\Modules\Prescription\Services;

use App\Modules\Prescription\Models\Prescription;
use App\Support\Services\AuditLogger;
use App\Support\Services\S3\PrescriptionS3Service;

/**
 * Generate signed URL for prescription preview after policy check.
 * Caller must authorize (e.g. order owner, assigned pharmacy, staff).
 */
class PrescriptionAccessService
{
    public function __construct(
        private PrescriptionS3Service $s3
    ) {}

    public function signedUrl(Prescription $prescription, int $ttlMinutes = 15, ?string $actorType = 'user', ?int $actorId = null): array
    {
        $result = $this->s3->signedUrl($prescription->s3_key, $ttlMinutes);

        AuditLogger::log(
            'prescription.access_granted',
            'prescription',
            $prescription->id,
            null,
            ['expires_at' => $result['expires_at']],
            $actorType,
            $actorId,
            $actorId
        );

        return $result;
    }
}
