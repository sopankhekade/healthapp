<?php

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;

/** Minimal reference for rx_review_requests.pharmacy_id. Full model may live in Vendors/Catalog. */
class Pharmacy extends Model
{
    protected $table = 'pharmacies';
}
