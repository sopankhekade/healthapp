<?php

namespace App\Modules\Labs\Http\Controllers\Api;

use App\Modules\Labs\Models\Lab;
use App\Modules\Labs\Models\LabPackage;
use App\Modules\Labs\Models\LabSlot;
use App\Modules\Labs\Models\LabTest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Browse labs, tests, packages, and available slots.
 */
class LabBrowseController extends Controller
{
    /**
     * List labs (optionally by city_id or pincode_id for serviceability).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Lab::query()->where('status', Lab::STATUS_APPROVED)->with('city');

        if ($request->has('city_id')) {
            $query->where('city_id', $request->input('city_id'));
        }
        if ($request->has('pincode_id')) {
            $query->whereHas('coveragePincodes', fn ($q) => $q->where('pincode_id', $request->input('pincode_id')));
        }

        $labs = $query->orderBy('name')->paginate($request->input('per_page', 15));

        return response()->json([
            'data' => $labs->getCollection()->map(fn (Lab $lab) => [
                'id' => $lab->id,
                'name' => $lab->name,
                'slug' => $lab->slug,
                'city_id' => $lab->city_id,
                'address_line' => $lab->address_line,
                'phone' => $lab->phone,
            ]),
            'meta' => ['current_page' => $labs->currentPage(), 'per_page' => $labs->perPage(), 'total' => $labs->total()],
        ]);
    }

    /**
     * List lab tests for a lab (active only).
     */
    public function tests(int $labId): JsonResponse
    {
        $lab = Lab::query()->where('status', Lab::STATUS_APPROVED)->findOrFail($labId);
        $tests = LabTest::query()->where('lab_id', $lab->id)->where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'data' => $tests->map(fn (LabTest $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'code' => $t->code,
                'description' => $t->description,
                'price' => (float) $t->price,
                'tat_hours' => $t->tat_hours,
            ]),
        ]);
    }

    /**
     * List lab packages for a lab (active only).
     */
    public function packages(int $labId): JsonResponse
    {
        $lab = Lab::query()->where('status', Lab::STATUS_APPROVED)->findOrFail($labId);
        $packages = LabPackage::query()->where('lab_id', $lab->id)->where('is_active', true)->with('tests')->orderBy('name')->get();

        return response()->json([
            'data' => $packages->map(fn (LabPackage $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'code' => $p->code,
                'description' => $p->description,
                'price' => (float) $p->price,
                'test_ids' => $p->tests->pluck('id')->values()->all(),
            ]),
        ]);
    }

    /**
     * List available slots for a lab on a given date (with capacity).
     */
    public function slots(Request $request, int $labId): JsonResponse
    {
        $request->validate(['date' => 'required|date']);
        $lab = Lab::query()->where('status', Lab::STATUS_APPROVED)->findOrFail($labId);
        $date = $request->input('date');
        $slotType = $request->input('slot_type', LabSlot::SLOT_TYPE_HOME_COLLECTION);

        $slots = LabSlot::query()
            ->where('lab_id', $lab->id)
            ->whereDate('date', $date)
            ->where('slot_type', $slotType)
            ->whereRaw('booked < capacity')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'data' => $slots->map(fn (LabSlot $s) => [
                'id' => $s->id,
                'date' => $s->date->toDateString(),
                'start_time' => $s->start_time,
                'end_time' => $s->end_time,
                'available' => $s->availableCount(),
                'slot_type' => $s->slot_type,
            ]),
        ]);
    }
}
