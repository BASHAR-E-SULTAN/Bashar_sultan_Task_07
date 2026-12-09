<?php

namespace App\Http\Controllers\Api\Clinic;

use App\Http\Controllers\Api\Clinic\Concerns\ListsAppointments;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\ListAppointmentsRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;

class DoctorAppointmentController extends Controller
{
    use ListsAppointments;

    public function index(ListAppointmentsRequest $request): JsonResponse
    {
        $doctorId = Doctor::where('user_id', $request->user()->id)->value('id');

        // A user without a doctor profile has no schedule
        abort_if($doctorId === null, 403);

        $query = Appointment::query()->forDoctor($doctorId);

        return $this->listResponse($request, $query, 'My schedule.');
    }
}
