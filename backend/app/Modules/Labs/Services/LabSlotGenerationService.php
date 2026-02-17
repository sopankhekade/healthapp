<?php

namespace App\Modules\Labs\Services;

use App\Modules\Labs\Models\Lab;
use App\Modules\Labs\Models\LabSlot;
use Carbon\Carbon;

/**
 * Generate lab slots (time windows) with capacity for home collection or walk-in.
 * Run via scheduled command or job for upcoming days.
 */
class LabSlotGenerationService
{
    public function __construct(
        private int $slotDurationMinutes = 60,
        private string $slotType = LabSlot::SLOT_TYPE_HOME_COLLECTION,
        private int $defaultCapacity = 5
    ) {}

    /**
     * Generate slots for a lab for the given date range.
     * Time windows: e.g. 08:00-09:00, 09:00-10:00 ... 18:00-19:00.
     *
     * @param  array{start_time: string, end_time: string}  $window  e.g. ['start_time' => '08:00', 'end_time' => '19:00']
     */
    public function generateForLab(
        Lab $lab,
        Carbon $fromDate,
        Carbon $toDate,
        array $window = ['start_time' => '08:00', 'end_time' => '19:00'],
        ?int $capacityPerSlot = null
    ): int {
        $capacity = $capacityPerSlot ?? $this->defaultCapacity;
        $count = 0;
        $date = $fromDate->copy();

        while ($date->lte($toDate)) {
            $count += $this->generateForDate($lab, $date, $window, $capacity);
            $date->addDay();
        }

        return $count;
    }

    /**
     * Generate slots for one date.
     *
     * @param  array{start_time: string, end_time: string}  $window
     */
    public function generateForDate(
        Lab $lab,
        Carbon $date,
        array $window = ['start_time' => '08:00', 'end_time' => '19:00'],
        ?int $capacity = null
    ): int {
        $capacity = $capacity ?? $this->defaultCapacity;
        $start = Carbon::parse($window['start_time']);
        $end = Carbon::parse($window['end_time']);
        $count = 0;

        $slotStart = $start->copy();
        while ($slotStart->copy()->addMinutes($this->slotDurationMinutes)->lte($end)) {
            $slotEnd = $slotStart->copy()->addMinutes($this->slotDurationMinutes);
            $exists = LabSlot::query()
                ->where('lab_id', $lab->id)
                ->whereDate('date', $date)
                ->where('start_time', $slotStart->format('H:i:s'))
                ->where('slot_type', $this->slotType)
                ->exists();

            if (! $exists) {
                LabSlot::query()->create([
                    'lab_id' => $lab->id,
                    'date' => $date->toDateString(),
                    'start_time' => $slotStart->format('H:i:s'),
                    'end_time' => $slotEnd->format('H:i:s'),
                    'capacity' => $capacity,
                    'booked' => 0,
                    'slot_type' => $this->slotType,
                ]);
                $count++;
            }
            $slotStart->addMinutes($this->slotDurationMinutes);
        }

        return $count;
    }
}
