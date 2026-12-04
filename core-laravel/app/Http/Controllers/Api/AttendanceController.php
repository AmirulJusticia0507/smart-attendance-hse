<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Exceptions\VisionServiceException;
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

        try {
            $attendance = $attendanceService->record(
                $employee,
                $request->safe()->only(['action', 'latitude', 'longitude']),
                $request->file('selfie'),
            );
        } catch (VisionServiceException $exception) {
            report($exception);

            return response()->json([
                'message' => 'Layanan verifikasi wajah sedang tidak tersedia. Coba lagi nanti.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $status = $attendance->check_out_at === null
            ? Response::HTTP_CREATED
            : Response::HTTP_OK;

        return (new AttendanceResource($attendance))
            ->response()
            ->setStatusCode($status);
    }
}
