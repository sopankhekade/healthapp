<?php

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prescription extends Model
{
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REUPLOAD_REQUESTED = 'reupload_requested';

    protected $table = 'prescriptions';

    protected $fillable = [
        'user_id',
        'order_id',
        's3_key',
        'mime_type',
        'status',
        'rejection_reason',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Auth\Models\User::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Orders\Models\Order::class, 'order_id');
    }

    public function rxReviewRequests(): HasMany
    {
        return $this->hasMany(RxReviewRequest::class, 'prescription_id');
    }

    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function canBeReviewed(): bool
    {
        return in_array($this->status, [self::STATUS_UPLOADED, self::STATUS_UNDER_REVIEW], true);
    }
}
