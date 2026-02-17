<?php

namespace App\Modules\Orders\Models;

use App\Modules\Orders\OrderState;
use App\Modules\Orders\OrderStateMachine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'order_number', 'user_id', 'address_id', 'city_id', 'status',
        'subtotal', 'shipping_amount', 'tax_amount', 'total_amount', 'currency', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class, 'order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('created_at');
    }

    public function transitionsTo(string $toStatus, ?string $notes = null): void
    {
        $from = $this->getRawOriginal('status') ?? $this->status;
        OrderStateMachine::recordOrderTransition($this, $toStatus, $notes);
        $this->update(['status' => $toStatus]);
        \App\Modules\Orders\Events\OrderStatusChanged::dispatch($this, $from, $toStatus, $notes);
    }

    public function canTransitionTo(string $toStatus): bool
    {
        return OrderState::canTransitionOrder($this->status, $toStatus);
    }
}
