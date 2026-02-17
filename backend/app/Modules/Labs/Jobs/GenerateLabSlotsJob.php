<?php

namespace App\Modules\Labs\Jobs;

use App\Modules\Labs\Models\Lab;
use App\Modules\Labs\Services\LabSlotGenerationService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Generate lab slots for upcoming days. Schedule daily (e.g. every day at 00:05).
 */
class GenerateLabSlotsJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        private int $daysAhead = 14,
        private ?int $labId = null
    ) {}

    public function handle(LabSlotGenerationService $slotService): void
    {
        $from = Carbon::today();
        $to = Carbon::today()->addDays($this->daysAhead);

        $query = Lab::query()->where('status', Lab::STATUS_APPROVED);
        if ($this->labId !== null) {
            $query->where('id', $this->labId);
        }
        $labs = $query->get();

        foreach ($labs as $lab) {
            $slotService->generateForLab($lab, $from, $to);
        }
    }
}
