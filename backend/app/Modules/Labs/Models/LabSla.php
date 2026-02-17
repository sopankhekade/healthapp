<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabSla extends Model
{
    protected $table = 'lab_sla';

    protected $fillable = [
        'lab_id', 'report_tat_hours', 'home_collection_sla_hours',
    ];

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class, 'lab_id');
    }
}
