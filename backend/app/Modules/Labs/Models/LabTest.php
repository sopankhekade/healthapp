<?php

namespace App\Modules\Labs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LabTest extends Model
{
    protected $table = 'lab_tests';

    protected $fillable = [
        'lab_id', 'name', 'code', 'description', 'price', 'tat_hours', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class, 'lab_id');
    }

    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(LabPackage::class, 'lab_package_lab_test', 'lab_test_id', 'lab_package_id');
    }
}
