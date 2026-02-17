<?php

namespace App\Modules\Prescription\Jobs;

use App\Modules\Prescription\Events\RxReviewRequestCreated;
use App\Modules\Prescription\Models\Prescription;
use App\Modules\Prescription\Models\RxReviewRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CreateRxReviewRequestJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly Prescription $prescription
    ) {}

    public function handle(): void
    {
        $order = $this->prescription->order;
        if (! $order) {
            return;
        }

        $subOrders = $order->subOrders()->get();
        if ($subOrders->isEmpty()) {
            $request = RxReviewRequest::query()->create([
                'prescription_id' => $this->prescription->id,
                'pharmacy_id' => null,
                'sub_order_id' => null,
                'status' => RxReviewRequest::STATUS_PENDING,
            ]);
            RxReviewRequestCreated::dispatch($request);
            return;
        }

        foreach ($subOrders as $subOrder) {
            $exists = RxReviewRequest::query()
                ->where('prescription_id', $this->prescription->id)
                ->where('sub_order_id', $subOrder->id)
                ->exists();
            if ($exists) {
                continue;
            }
            $request = RxReviewRequest::query()->create([
                'prescription_id' => $this->prescription->id,
                'pharmacy_id' => $subOrder->pharmacy_id,
                'sub_order_id' => $subOrder->id,
                'status' => RxReviewRequest::STATUS_PENDING,
            ]);
            RxReviewRequestCreated::dispatch($request);
        }

        $this->prescription->update(['status' => Prescription::STATUS_UNDER_REVIEW]);
    }
}
