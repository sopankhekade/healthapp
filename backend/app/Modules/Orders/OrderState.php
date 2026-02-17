<?php

namespace App\Modules\Orders;

final class OrderState
{
    public const DRAFT = 'DRAFT';
    public const PAYMENT_PENDING = 'PAYMENT_PENDING';
    public const PAID = 'PAID';
    public const RX_REQUIRED = 'RX_REQUIRED';
    public const RX_UNDER_REVIEW = 'RX_UNDER_REVIEW';
    public const CONFIRMED = 'CONFIRMED';
    public const PACKING = 'PACKING';
    public const DISPATCHED = 'DISPATCHED';
    public const OUT_FOR_DELIVERY = 'OUT_FOR_DELIVERY';
    public const DELIVERED = 'DELIVERED';
    public const CANCELLED = 'CANCELLED';
    public const REFUND_PENDING = 'REFUND_PENDING';
    public const REFUNDED = 'REFUNDED';
    public const FAILED = 'FAILED';

    public const ALL = [
        self::DRAFT,
        self::PAYMENT_PENDING,
        self::PAID,
        self::RX_REQUIRED,
        self::RX_UNDER_REVIEW,
        self::CONFIRMED,
        self::PACKING,
        self::DISPATCHED,
        self::OUT_FOR_DELIVERY,
        self::DELIVERED,
        self::CANCELLED,
        self::REFUND_PENDING,
        self::REFUNDED,
        self::FAILED,
    ];

    /** Parent order allowed transitions: from => [to, ...] */
    public const ORDER_TRANSITIONS = [
        self::DRAFT => [self::PAYMENT_PENDING, self::CANCELLED],
        self::PAYMENT_PENDING => [self::PAID, self::FAILED, self::CANCELLED],
        self::PAID => [self::RX_REQUIRED, self::RX_UNDER_REVIEW, self::CONFIRMED, self::REFUND_PENDING],
        self::RX_REQUIRED => [self::RX_UNDER_REVIEW, self::CANCELLED, self::REFUND_PENDING],
        self::RX_UNDER_REVIEW => [self::CONFIRMED, self::RX_REQUIRED, self::CANCELLED, self::REFUND_PENDING],
        self::CONFIRMED => [self::PACKING, self::REFUND_PENDING],
        self::PACKING => [self::DISPATCHED, self::REFUND_PENDING],
        self::DISPATCHED => [self::OUT_FOR_DELIVERY],
        self::OUT_FOR_DELIVERY => [self::DELIVERED],
        self::DELIVERED => [],
        self::CANCELLED => [],
        self::REFUND_PENDING => [self::REFUNDED, self::FAILED],
        self::REFUNDED => [],
        self::FAILED => [],
    ];

    /** Sub-order allowed transitions (simplified: follow parent flow) */
    public const SUB_ORDER_TRANSITIONS = [
        self::DRAFT => [self::PAYMENT_PENDING, self::CANCELLED],
        self::PAYMENT_PENDING => [self::PAID, self::FAILED, self::CANCELLED],
        self::PAID => [self::RX_REQUIRED, self::RX_UNDER_REVIEW, self::CONFIRMED],
        self::RX_REQUIRED => [self::RX_UNDER_REVIEW, self::CANCELLED],
        self::RX_UNDER_REVIEW => [self::CONFIRMED, self::RX_REQUIRED, self::CANCELLED],
        self::CONFIRMED => [self::PACKING],
        self::PACKING => [self::DISPATCHED],
        self::DISPATCHED => [self::OUT_FOR_DELIVERY],
        self::OUT_FOR_DELIVERY => [self::DELIVERED],
        self::DELIVERED => [],
        self::CANCELLED => [],
        self::REFUND_PENDING => [self::REFUNDED],
        self::REFUNDED => [],
        self::FAILED => [],
    ];

    public static function canTransitionOrder(?string $from, string $to): bool
    {
        if ($from === null) {
            return $to === self::DRAFT;
        }
        return in_array($to, self::ORDER_TRANSITIONS[$from] ?? [], true);
    }

    public static function canTransitionSubOrder(?string $from, string $to): bool
    {
        if ($from === null) {
            return $to === self::DRAFT;
        }
        return in_array($to, self::SUB_ORDER_TRANSITIONS[$from] ?? [], true);
    }
}
