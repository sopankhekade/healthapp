<?php

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RxReviewRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REUPLOAD_REQUESTED = 'reupload_requested';

    protected $table = 'rx_review_requests';

    protected $fillable = [
        'prescription_id',
        'pharmacy_id',
        'sub_order_id',
        'status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'pharmacy_id');
    }

    public function subOrder(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Orders\Models\SubOrder::class, 'sub_order_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(RxReviewAction::class, 'rx_review_request_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
