<?php

namespace App\Modules\Realtime\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Send push notifications via Firebase Cloud Messaging (HTTP v1).
 * Requires FCM credentials: service account JSON or server key.
 */
class FcmService
{
    private ?string $serverKey = null;
    private ?string $projectId = null;

    public function __construct()
    {
        $this->serverKey = config('services.fcm.server_key');
        $this->projectId = config('services.fcm.project_id');
    }

    /**
     * Send to multiple device tokens (legacy HTTP or FCM v1 with OAuth).
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): void
    {
        if (empty($tokens) || ! $this->serverKey) {
            return;
        }
        foreach (array_chunk($tokens, 500) as $chunk) {
            $this->sendChunk($chunk, $title, $body, $data);
        }
    }

    private function sendChunk(array $tokens, string $title, string $body, array $data): void
    {
        $payload = [
            'registration_ids' => $tokens,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $data,
            'priority' => 'high',
        ];
        try {
            $response = Http::withHeaders([
                'Authorization' => 'key=' . $this->serverKey,
                'Content-Type' => 'application/json',
            ])->post('https://fcm.googleapis.com/fcm/send', $payload);
            if (! $response->successful()) {
                Log::warning('FCM send failed', ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (\Throwable $e) {
            Log::error('FCM exception', ['message' => $e->getMessage()]);
        }
    }
}
