<?php

namespace Tests\Unit;

use App\Modules\Payments\Services\RazorpayClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RazorpayWebhookSignatureTest extends TestCase
{
    #[Test]
    public function verify_accepts_valid_hmac_signature(): void
    {
        $secret = 'webhook_secret';
        $body = '{"event":"payment.captured","payload":{}}';
        $signature = hash_hmac('sha256', $body, $secret);
        self::assertTrue(RazorpayClient::verifyWebhookSignature($body, $signature, $secret));
    }

    #[Test]
    public function verify_rejects_invalid_signature(): void
    {
        $secret = 'webhook_secret';
        $body = '{"event":"payment.captured"}';
        self::assertFalse(RazorpayClient::verifyWebhookSignature($body, 'wrong_signature', $secret));
    }

    #[Test]
    public function verify_rejects_tampered_body(): void
    {
        $secret = 'webhook_secret';
        $body = '{"event":"payment.captured"}';
        $signature = hash_hmac('sha256', $body, $secret);
        self::assertFalse(RazorpayClient::verifyWebhookSignature('{"event":"payment.failed"}', $signature, $secret));
    }

    #[Test]
    public function verify_rejects_empty_secret_with_valid_signature(): void
    {
        $body = '{"event":"payment.captured"}';
        $signature = hash_hmac('sha256', $body, 'actual_secret');
        self::assertFalse(RazorpayClient::verifyWebhookSignature($body, $signature, ''));
    }
}
