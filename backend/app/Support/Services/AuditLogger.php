<?php

namespace App\Support\Services;

use Illuminate\Support\Facades\DB;

/**
 * Programmatic audit log for domain actions (prescription, orders, etc.).
 * Complements HTTP request logging in AuditLog middleware.
 */
final class AuditLogger
{
    public static function log(
        string $action,
        string $auditableType,
        int|string $auditableId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $actorType = 'user',
        ?int $actorId = null,
        ?int $userId = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): void {
        try {
            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'actor_type' => $actorType,
                'actor_id' => $actorId,
                'action' => $action,
                'auditable_type' => $auditableType,
                'auditable_id' => $auditableId,
                'old_values' => $oldValues !== null ? json_encode($oldValues) : null,
                'new_values' => $newValues !== null ? json_encode($newValues) : null,
                'ip' => $ip,
                'user_agent' => $userAgent,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Do not break flow if audit fails
        }
    }
}
