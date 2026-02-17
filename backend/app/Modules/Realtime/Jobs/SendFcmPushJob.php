<?php

namespace App\Modules\Realtime\Jobs;

use App\Modules\Realtime\Models\UserPushToken;
use App\Modules\Realtime\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Send FCM push notification for an outbox event (user channel only; staff/vendor can be extended).
 */
class SendFcmPushJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private string $channelType,
        private string $channelKey,
        private string $eventType,
        private array $payload
    ) {}

    public function handle(FcmService $fcm): void
    {
        if ($this->channelType !== 'user') {
            return;
        }
        $userId = (int) $this->channelKey;
        $tokens = UserPushToken::query()->where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            return;
        }
        $title = $this->titleForEvent($this->eventType);
        $body = $this->bodyForEvent($this->eventType, $this->payload);
        $fcm->sendToTokens($tokens, $title, $body, $this->payload);
    }

    private function titleForEvent(string $eventType): string
    {
        return match ($eventType) {
            'OrderStatusUpdated' => 'Order update',
            'RxReviewUpdated' => 'Prescription update',
            'LabBookingUpdated' => 'Lab booking update',
            'ReportReady' => 'Report ready',
            default => 'Update',
        };
    }

    private function bodyForEvent(string $eventType, array $payload): string
    {
        return match ($eventType) {
            'OrderStatusUpdated' => $payload['status'] ?? 'Your order status has changed.',
            'RxReviewUpdated' => $payload['action'] ?? 'Your prescription review was updated.',
            'LabBookingUpdated' => $payload['status'] ?? 'Your lab booking was updated.',
            'ReportReady' => 'Your lab report is ready to view.',
            default => 'You have a new update.',
        };
    }
}
