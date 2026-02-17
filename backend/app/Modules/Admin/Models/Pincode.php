<?php

namespace App\Modules\Admin\Models;

use Illuminate\Database\Eloquent\Model;

class Pincode extends Model
{
    protected $table = 'pincodes';

    protected $fillable = ['city_id', 'pincode', 'area', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
