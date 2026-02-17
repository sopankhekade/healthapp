<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuditLog
{
    private const SANITIZE_KEYS = ['password', 'otp', 'refresh_token', 'token', 'current_password'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $this->log($request, $response);

        return $response;
    }

    private function log(Request $request, Response $response): void
    {
        $userId = $request->user()?->id;
        $actorType = 'user';
        $actorId = $userId;

        $staffUserId = $request->attributes->get('staff_user_id');
        $vendorPharmacyId = $request->attributes->get('vendor_pharmacy_id');
        $vendorLabId = $request->attributes->get('vendor_lab_id');

        if ($staffUserId !== null) {
            $actorType = $vendorPharmacyId || $vendorLabId ? 'vendor' : 'staff';
            $actorId = $vendorPharmacyId ?? $vendorLabId ?? $staffUserId;
        }

        $action = $request->method() . ' ' . ($request->route()?->uri() ?? $request->path());
        $payload = $this->sanitize($request->all());

        try {
            DB::table('audit_logs')->insert([
            'user_id' => $actorType === 'user' ? $userId : null,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'auditable_type' => 'http_request',
            'auditable_id' => 0,
            'old_values' => null,
            'new_values' => json_encode([
                'payload' => $payload,
                'response_status' => $response->getStatusCode(),
            ]),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ]);
        } catch (\Throwable) {
            // Do not break response if audit fails
        }
    }

    private function sanitize(array $data): array
    {
        foreach (self::SANITIZE_KEYS as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = '***';
            }
        }
        return $data;
    }
}
