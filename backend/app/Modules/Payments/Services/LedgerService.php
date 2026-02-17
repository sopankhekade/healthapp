<?php

namespace App\Modules\Payments\Services;

use Illuminate\Support\Facades\DB;

class LedgerService
{
    public const PARTY_USER = 'user';
    public const PARTY_PLATFORM = 'platform';
    public const PARTY_PHARMACY = 'pharmacy';
    public const REFERENCE_PAYMENT = 'payment';
    public const REFERENCE_REFUND = 'refund';
    public const REFERENCE_ORDER = 'order';
    public const ENTRY_DEBIT = 'debit';
    public const ENTRY_CREDIT = 'credit';

    public function recordPaymentCaptured(int $paymentId, int $orderId, int $userId, float $amount, string $currency = 'INR'): void
    {
        DB::table('ledger_entries')->insert([
            ['reference_type' => self::REFERENCE_PAYMENT, 'reference_id' => $paymentId, 'party_type' => self::PARTY_USER, 'party_id' => $userId, 'entry_type' => self::ENTRY_DEBIT, 'amount' => $amount, 'currency' => $currency, 'description' => 'Payment captured'],
            ['reference_type' => self::REFERENCE_PAYMENT, 'reference_id' => $paymentId, 'party_type' => self::PARTY_PLATFORM, 'party_id' => 0, 'entry_type' => self::ENTRY_CREDIT, 'amount' => $amount, 'currency' => $currency, 'description' => 'Payment received'],
        ]);
    }

    public function recordRefundProcessed(int $refundId, int $paymentId, int $orderId, int $userId, float $amount, string $currency = 'INR'): void
    {
        DB::table('ledger_entries')->insert([
            ['reference_type' => self::REFERENCE_REFUND, 'reference_id' => $refundId, 'party_type' => self::PARTY_PLATFORM, 'party_id' => 0, 'entry_type' => self::ENTRY_DEBIT, 'amount' => $amount, 'currency' => $currency, 'description' => 'Refund issued'],
            ['reference_type' => self::REFERENCE_REFUND, 'reference_id' => $refundId, 'party_type' => self::PARTY_USER, 'party_id' => $userId, 'entry_type' => self::ENTRY_CREDIT, 'amount' => $amount, 'currency' => $currency, 'description' => 'Refund received'],
        ]);
    }
}
