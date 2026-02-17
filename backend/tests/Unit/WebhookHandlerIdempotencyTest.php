<?php

namespace Tests\Unit;

use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentWebhookEvent;
use App\Modules\Payments\Services\LedgerService;
use App\Modules\Payments\Services\RazorpayClient;
use App\Modules\Payments\Services\WebhookHandlerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WebhookHandlerIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedMinimalSchema();
    }

    private function seedMinimalSchema(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('users')) {
            DB::getSchemaBuilder()->create('users', function ($t) {
                $t->id();
                $t->string('name');
                $t->string('email')->unique();
                $t->string('password');
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('cities')) {
            DB::getSchemaBuilder()->create('cities', function ($t) {
                $t->id();
                $t->string('name');
                $t->string('slug')->unique();
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('addresses')) {
            DB::getSchemaBuilder()->create('addresses', function ($t) {
                $t->id();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
                $t->string('line1');
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('orders')) {
            DB::getSchemaBuilder()->create('orders', function ($t) {
                $t->id();
                $t->string('order_number')->unique();
                $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $t->foreignId('address_id')->constrained('addresses')->cascadeOnDelete();
                $t->foreignId('city_id')->constrained('cities')->cascadeOnDelete();
                $t->string('status', 30)->default('PAYMENT_PENDING');
                $t->decimal('total_amount', 12, 2)->default(100);
                $t->string('currency', 3)->default('INR');
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('payments')) {
            DB::getSchemaBuilder()->create('payments', function ($t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->string('razorpay_order_id')->nullable()->unique();
                $t->string('payment_id')->nullable()->unique();
                $t->string('status', 30)->default('created');
                $t->decimal('amount', 12, 2);
                $t->string('currency', 3)->default('INR');
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('payment_webhook_events')) {
            DB::getSchemaBuilder()->create('payment_webhook_events', function ($t) {
                $t->id();
                $t->string('razorpay_event_id', 100)->unique();
                $t->string('event_type', 80)->nullable();
                $t->timestamp('processed_at')->nullable();
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('order_status_history')) {
            DB::getSchemaBuilder()->create('order_status_history', function ($t) {
                $t->id();
                $t->foreignId('order_id')->nullable()->constrained('orders')->cascadeOnDelete();
                $t->unsignedBigInteger('sub_order_id')->nullable();
                $t->string('from_status', 30)->nullable();
                $t->string('to_status', 30);
                $t->timestamp('created_at')->useCurrent();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('sub_orders')) {
            DB::getSchemaBuilder()->create('sub_orders', function ($t) {
                $t->id();
                $t->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $t->string('partner_type', 20);
                $t->unsignedBigInteger('pharmacy_id')->nullable();
                $t->string('status', 30)->default('PAYMENT_PENDING');
                $t->timestamps();
            });
        }
        if (! DB::getSchemaBuilder()->hasTable('ledger_entries')) {
            DB::getSchemaBuilder()->create('ledger_entries', function ($t) {
                $t->id();
                $t->string('reference_type', 100);
                $t->unsignedBigInteger('reference_id');
                $t->string('party_type', 50);
                $t->unsignedBigInteger('party_id');
                $t->string('entry_type', 20);
                $t->decimal('amount', 12, 2);
                $t->string('currency', 3)->default('INR');
                $t->timestamp('created_at')->useCurrent();
            });
        }
    }

    #[Test]
    public function same_event_id_processed_twice_marks_processed_only_once(): void
    {
        $userId = DB::table('users')->insertGetId(['name' => 'U', 'email' => 'u@t.com', 'password' => 'x', 'created_at' => now(), 'updated_at' => now()]);
        $cityId = DB::table('cities')->insertGetId(['name' => 'C', 'slug' => 'c', 'created_at' => now(), 'updated_at' => now()]);
        $addrId = DB::table('addresses')->insertGetId(['user_id' => $userId, 'city_id' => $cityId, 'line1' => 'L1', 'created_at' => now(), 'updated_at' => now()]);
        $orderId = DB::table('orders')->insertGetId(['order_number' => 'ORD1', 'user_id' => $userId, 'address_id' => $addrId, 'city_id' => $cityId, 'status' => 'PAYMENT_PENDING', 'total_amount' => 100, 'currency' => 'INR', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('payments')->insert(['order_id' => $orderId, 'razorpay_order_id' => 'order_rz', 'payment_id' => 'pay_rz', 'status' => 'created', 'amount' => 100, 'currency' => 'INR', 'created_at' => now(), 'updated_at' => now()]);

        $eventId = 'evt_' . uniqid();
        $payload = [
            'event' => ['id' => $eventId, 'event' => 'payment.captured'],
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_rz',
                        'order_id' => 'order_rz',
                        'method' => 'upi',
                        'status' => 'captured',
                    ],
                ],
            ],
        ];

        $handler = new WebhookHandlerService(
            Mockery::mock(RazorpayClient::class),
            new LedgerService
        );

        $handler->handleEvent($eventId, 'payment.captured', $payload);
        $firstProcessedAt = PaymentWebhookEvent::query()->where('razorpay_event_id', $eventId)->value('processed_at');
        self::assertNotNull($firstProcessedAt);

        $handler->handleEvent($eventId, 'payment.captured', $payload);
        $count = PaymentWebhookEvent::query()->where('razorpay_event_id', $eventId)->count();
        self::assertSame(1, $count);

        $payment = Payment::query()->where('order_id', $orderId)->first();
        self::assertSame(Payment::STATUS_CAPTURED, $payment->status);
    }
}
