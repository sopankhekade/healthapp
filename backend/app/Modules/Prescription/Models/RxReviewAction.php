<?php

namespace App\Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxReviewAction extends Model
{
    public const ACTION_APPROVED = 'approved';
    public const ACTION_REJECTED = 'rejected';
    public const ACTION_REUPLOAD_REQUESTED = 'reupload_requested';

    protected $table = 'rx_review_actions';

    protected $fillable = [
        'rx_review_request_id',
        'user_id',
        'action',
        'notes',
    ];

    public function rxReviewRequest(): BelongsTo
    {
        return $this->belongsTo(RxReviewRequest::class, 'rx_review_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Auth\Models\User::class, 'user_id');
    }
}
