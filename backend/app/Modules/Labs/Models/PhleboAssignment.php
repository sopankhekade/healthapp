<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PhleboAssignment extends Model
{
    protected $table = 'phlebo_assignments';

    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'lab_booking_id', 'staff_user_id', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function labBooking(): BelongsTo
    {
        return $this->belongsTo(LabBooking::class, 'lab_booking_id');
    }

    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'staff_user_id');
    }
}
