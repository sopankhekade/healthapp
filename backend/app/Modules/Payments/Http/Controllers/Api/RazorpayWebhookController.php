<?php

namespace App\Modules\Payments\Http\Controllers\Api;

use App\Modules\Payments\Services\RazorpayClient;
use App\Modules\Payments\Services\WebhookHandlerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RazorpayWebhookController extends Controller
{
    public function __construct(
        private WebhookHandlerService $handler
    ) {}

    /**
     * Razorpay webhook. Must use raw body for signature verification.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Razorpay-Signature', '');
        $secret = config('razorpay.webhook_secret');
        if (! $secret || ! RazorpayClient::verifyWebhookSignature($rawBody, $signature, $secret)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }
        $event = $payload['event'] ?? null;
        $eventId = null;
        $eventType = null;
        if (is_array($event)) {
            $eventId = $event['id'] ?? null;
            $eventType = $event['event'] ?? null;
        } elseif (is_string($event)) {
            $eventType = $event;
        }
        if (! $eventId) {
            $entityId = $payload['payload']['payment']['entity']['id'] ?? $payload['payload']['refund']['entity']['id'] ?? null;
            $eventId = $eventType ? $eventType . ':' . ($entityId ?? uniqid('evt_')) : ('evt_' . md5($rawBody));
        }
        if (! $eventType) {
            $eventType = $payload['event']['event'] ?? 'unknown';
        }

        try {
            $this->handler->handleEvent($eventId, (string) $eventType, $payload);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Processing failed'], 500);
        }

        return response()->json(['message' => 'OK']);
    }
}
