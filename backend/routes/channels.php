<?php

use App\Modules\Orders\Models\Order;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

Broadcast::channel('order.{orderId}', function ($user, $orderId) {
    $order = Order::query()->find($orderId);
    return $order && (int) $order->user_id === (int) $user->id;
});

Broadcast::channel('staff.{team}', function ($user, $team) {
    $staff = \Illuminate\Support\Facades\DB::table('staff_users')
        ->where('user_id', $user->id)
        ->where('status', 'active')
        ->first();
    return $staff !== null;
});

Broadcast::channel('vendor.{vendorId}', function ($user, $vendorId) {
    $staff = \Illuminate\Support\Facades\DB::table('staff_users')
        ->where('user_id', $user->id)
        ->where('status', 'active')
        ->where(function ($q) use ($vendorId) {
            $q->where('pharmacy_id', $vendorId)->orWhere('lab_id', $vendorId);
        })
        ->first();
    return $staff !== null;
});
