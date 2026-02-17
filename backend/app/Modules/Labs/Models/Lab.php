<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lab extends Model
{
    use SoftDeletes;

    protected $table = 'labs';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'city_id', 'name', 'slug', 'license_number', 'phone', 'email',
        'address_line', 'status', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function tests(): HasMany
    {
        return $this->hasMany(LabTest::class, 'lab_id');
    }

    public function packages(): HasMany
    {
        return $this->hasMany(LabPackage::class, 'lab_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(LabSlot::class, 'lab_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(LabBooking::class, 'lab_id');
    }

    public function coveragePincodes(): HasMany
    {
        return $this->hasMany(LabCoveragePincode::class, 'lab_id');
    }

    public function sla(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(LabSla::class, 'lab_id');
    }
}
