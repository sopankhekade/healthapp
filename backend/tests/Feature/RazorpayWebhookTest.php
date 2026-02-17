<?php

namespace Tests\Feature;

use App\Modules\Payments\Models\PaymentWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RazorpayWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'test_webhook_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['razorpay.webhook_secret' => $this->webhookSecret]);
    }

    private function signPayload(string $body): string
    {
        return hash_hmac('sha256', $body, $this->webhookSecret);
    }

    #[Test]
    public function webhook_rejects_invalid_signature(): void
    {
        $body = json_encode(['event' => ['id' => 'evt_123', 'event' => 'payment.captured']]);
        $response = $this->withBody($body, 'application/json')
            ->withHeader('X-Razorpay-Signature', 'invalid_signature')
            ->post('/api/v1/webhooks/razorpay');
        $response->assertStatus(400);
        $response->assertJson(['message' => 'Invalid signature']);
    }

    #[Test]
    public function webhook_accepts_valid_signature(): void
    {
        $body = json_encode([
            'event' => ['id' => 'evt_valid_123', 'event' => 'payment.captured'],
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_xyz',
                        'order_id' => 'order_abc',
                        'method' => 'upi',
                        'status' => 'captured',
                    ],
                ],
            ],
        ]);
        $sig = $this->signPayload($body);
        $response = $this->withBody($body, 'application/json')
            ->withHeader('X-Razorpay-Signature', $sig)
            ->post('/api/v1/webhooks/razorpay');
        $response->assertStatus(200);
    }

    #[Test]
    public function webhook_idempotency_duplicate_event_returns_200_without_double_processing(): void
    {
        $eventId = 'evt_idempotent_' . uniqid();
        $body = json_encode([
            'event' => ['id' => $eventId, 'event' => 'payment.captured'],
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_idem',
                        'order_id' => 'order_idem',
                        'method' => 'card',
                        'status' => 'captured',
                    ],
                ],
            ],
        ]);
        $sig = $this->signPayload($body);

        PaymentWebhookEvent::query()->create([
            'razorpay_event_id' => $eventId,
            'event_type' => 'payment.captured',
            'processed_at' => now(),
        ]);

        $response = $this->withBody($body, 'application/json')
            ->withHeader('X-Razorpay-Signature', $sig)
            ->post('/api/v1/webhooks/razorpay');
        $response->assertStatus(200);

        $count = PaymentWebhookEvent::query()->where('razorpay_event_id', $eventId)->count();
        self::assertSame(1, $count);
    }
}
