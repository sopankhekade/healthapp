<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabSlot extends Model
{
    protected $table = 'lab_slots';

    public const SLOT_TYPE_HOME_COLLECTION = 'home_collection';
    public const SLOT_TYPE_WALK_IN = 'walk_in';

    protected $fillable = [
        'lab_id', 'date', 'start_time', 'end_time', 'capacity', 'booked', 'slot_type',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class, 'lab_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(LabBooking::class, 'lab_slot_id');
    }

    public function hasCapacity(): bool
    {
        return $this->booked < $this->capacity;
    }

    public function availableCount(): int
    {
        return max(0, $this->capacity - $this->booked);
    }
}
