<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabBooking extends Model
{
    protected $table = 'lab_bookings';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_SAMPLE_COLLECTED = 'sample_collected';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_REPORT_READY = 'report_ready';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id', 'lab_id', 'lab_slot_id', 'order_id', 'sub_order_id', 'address_id',
        'booking_number', 'status', 'amount', 'scheduled_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'scheduled_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Auth\Models\User::class, 'user_id');
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class, 'lab_id');
    }

    public function labSlot(): BelongsTo
    {
        return $this->belongsTo(LabSlot::class, 'lab_slot_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class, 'address_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(LabBookingItem::class, 'lab_booking_id');
    }

    public function phleboAssignments(): HasMany
    {
        return $this->hasMany(PhleboAssignment::class, 'lab_booking_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(LabReport::class, 'lab_booking_id');
    }
}
