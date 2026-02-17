<?php

namespace App\Modules\Realtime\Models;

use Illuminate\Database\Eloquent\Model;

class EventOutbox extends Model
{
    public const CHANNEL_USER = 'user';
    public const CHANNEL_ORDER = 'order';
    public const CHANNEL_STAFF = 'staff';
    public const CHANNEL_VENDOR = 'vendor';

    public const EVENT_ORDER_STATUS_UPDATED = 'OrderStatusUpdated';
    public const EVENT_RX_REVIEW_UPDATED = 'RxReviewUpdated';
    public const EVENT_LAB_BOOKING_UPDATED = 'LabBookingUpdated';
    public const EVENT_REPORT_READY = 'ReportReady';

    public $timestamps = false;

    protected $table = 'event_outbox';

    protected $fillable = [
        'channel_type', 'channel_key', 'event_type', 'payload', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function scopeUnsent($query)
    {
        return $query->whereNull('sent_at');
    }
}
