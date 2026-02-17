<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabReport extends Model
{
    public $timestamps = false;

    protected $table = 'lab_reports';

    public const REPORT_TYPE_PDF = 'pdf';
    public const REPORT_TYPE_IMAGE = 'image';

    protected $fillable = [
        'lab_booking_id', 'lab_test_id', 's3_key', 'mime_type', 'report_type', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function labBooking(): BelongsTo
    {
        return $this->belongsTo(LabBooking::class, 'lab_booking_id');
    }

    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class, 'lab_test_id');
    }
}
