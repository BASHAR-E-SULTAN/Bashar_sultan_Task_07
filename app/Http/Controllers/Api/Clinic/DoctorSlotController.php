<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\SlotsRequest;
use App\Models\Doctor;
use App\Services\SlotService;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

/**
 * Free time slots of a doctor on a given day.
 */
class DoctorSlotController extends Controller
{
    /**
     * GET /api/doctors/{doctor}/slots?date=2026-12-13
     */
    public function index(SlotsRequest $request, Doctor $doctor, SlotService $slotService): JsonResponse
    {
        // An inactive doctor cannot be booked
        abort_if(!$doctor->is_active, 404);

        $date = Carbon::parse($request->validated('date'))->startOfDay();

        // Rule R1 (past date) and the maximum advance period
        $slotService->ensureDateIsBookable($date);

        $slots = $slotService->availableSlots($doctor, $date);

        return ApiResponse::success(
            [
                'doctor_id' => $doctor->id,
                'date' => $date->toDateString(),
                'appointment_duration' => $doctor->appointment_duration,
                'slots' => $slots->map(fn(array $slot) => [
                    'starts_at' => $slot['start']->format('Y-m-d H:i'), // send this value when booking
                    'start_time' => $slot['start']->format('H:i'),
                    'end_time' => $slot['end']->format('H:i'),
                ])->values(),
            ],
            'Available slots.',
            200,
            ['total' => $slots->count()]
        );
    }
}
