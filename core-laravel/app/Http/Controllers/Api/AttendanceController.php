<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AttendanceController extends Controller
{
    public function store(StoreAttendanceRequest $request, AttendanceService $attendanceService): JsonResponse
    {
        $employee = $request->user()?->employee;

        abort_if($employee === null, Response::HTTP_FORBIDDEN, 'Akun belum terhubung ke data karyawan.');

        $attendance = $attendanceService->record(
            $employee,
            $request->safe()->only(['latitude', 'longitude', 'location_label']),
            $request->file('selfie'),
        );

        return (new AttendanceResource($attendance))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
