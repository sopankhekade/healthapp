<?php

namespace App\Modules\Orders\Models;

use App\Modules\Orders\OrderState;
use App\Modules\Orders\OrderStateMachine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubOrder extends Model
{
    protected $table = 'sub_orders';

    protected $fillable = [
        'order_id', 'partner_type', 'pharmacy_id', 'lab_id', 'sub_order_number', 'status',
        'subtotal', 'shipping_amount', 'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'sub_order_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(InventoryReservation::class, 'sub_order_id');
    }

    public function transitionsTo(string $toStatus, ?string $notes = null): void
    {
        OrderStateMachine::recordSubOrderTransition($this, $toStatus, $notes);
        $this->update(['status' => $toStatus]);
    }

    public function canTransitionTo(string $toStatus): bool
    {
        return OrderState::canTransitionSubOrder($this->status, $toStatus);
    }
}
