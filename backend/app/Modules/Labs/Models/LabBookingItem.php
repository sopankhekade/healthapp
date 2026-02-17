<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabBookingItem extends Model
{
    protected $table = 'lab_booking_items';

    protected $fillable = [
        'lab_booking_id', 'lab_test_id', 'lab_package_id', 'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(LabBooking::class, 'lab_booking_id');
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }

    public function labPackage(): BelongsTo
    {
        return $this->belongsTo(LabPackage::class, 'lab_package_id');
    }
}
