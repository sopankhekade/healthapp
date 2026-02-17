<?php

namespace App\Modules\Labs\Services;

use App\Modules\Labs\Events\LabBookingCreated;
use App\Modules\Labs\Models\LabBooking;
use App\Modules\Labs\Models\LabBookingItem;
use App\Modules\Labs\Models\LabPackage;
use App\Modules\Labs\Models\LabSlot;
use App\Modules\Labs\Models\LabTest;
use Illuminate\Support\Facades\DB;

/**
 * Create lab booking with concurrency safety: transaction + row lock on slot.
 */
class LabBookingService
{
    /**
     * @param  array<int, array{lab_test_id?: int, lab_package_id?: int, price: float}>  $items  Each item has either lab_test_id or lab_package_id and price
     * @throws \RuntimeException When slot has no capacity (after lock)
     */
    public function createBooking(
        int $userId,
        int $labId,
        int $labSlotId,
        ?int $addressId,
        array $items,
        ?int $orderId = null,
        ?int $subOrderId = null
    ): LabBooking {
        if (empty($items)) {
            throw new \InvalidArgumentException('At least one test or package is required.');
        }

        return DB::transaction(function () use ($userId, $labId, $labSlotId, $addressId, $items, $orderId, $subOrderId) {
            $slot = LabSlot::query()
                ->where('lab_id', $labId)
                ->where('id', $labSlotId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $slot->hasCapacity()) {
                throw new \RuntimeException('This slot has no available capacity. Please choose another slot.');
            }

            $totalAmount = 0;
            foreach ($items as $item) {
                $totalAmount += (float) ($item['price'] ?? 0);
            }

            $bookingNumber = 'LAB-' . now()->format('YmdHis') . '-' . strtoupper(substr(uniqid(), -4));

            $booking = LabBooking::query()->create([
                'user_id' => $userId,
                'lab_id' => $labId,
                'lab_slot_id' => $labSlotId,
                'order_id' => $orderId,
                'sub_order_id' => $subOrderId,
                'address_id' => $addressId,
                'booking_number' => $bookingNumber,
                'status' => LabBooking::STATUS_CONFIRMED,
                'amount' => $totalAmount,
                'scheduled_date' => $slot->date,
            ]);

            foreach ($items as $item) {
                LabBookingItem::query()->create([
                    'lab_booking_id' => $booking->id,
                    'lab_test_id' => $item['lab_test_id'] ?? null,
                    'lab_package_id' => $item['lab_package_id'] ?? null,
                    'price' => $item['price'],
                ]);
            }

            $slot->increment('booked');

            $booking->refresh();
            LabBookingCreated::dispatch($booking);

            return $booking->fresh(['items', 'labSlot']);
        });
    }

    /**
     * Resolve booking items from test IDs and/or package IDs (fetch prices from lab).
     *
     * @param  array<int>  $labTestIds
     * @param  array<int>  $labPackageIds
     * @return array<int, array{lab_test_id?: int, lab_package_id?: int, price: float}>
     */
    public function resolveItems(int $labId, array $labTestIds = [], array $labPackageIds = []): array
    {
        $items = [];
        foreach ($labTestIds as $id) {
            $test = LabTest::query()->where('lab_id', $labId)->where('id', $id)->where('is_active', true)->firstOrFail();
            $items[] = ['lab_test_id' => $test->id, 'lab_package_id' => null, 'price' => (float) $test->price];
        }
        foreach ($labPackageIds as $id) {
            $pkg = LabPackage::query()->where('lab_id', $labId)->where('id', $id)->where('is_active', true)->firstOrFail();
            $items[] = ['lab_test_id' => null, 'lab_package_id' => $pkg->id, 'price' => (float) $pkg->price];
        }
        return $items;
    }
}
