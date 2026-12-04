<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\WorkSite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AttendanceService
{
    public function __construct(private readonly VisionService $vision) {}

    /**
     * @param  array{latitude: float|string, longitude: float|string, location_label?: string|null}  $data
     */
    public function record(Employee $employee, array $data, UploadedFile $selfie): Attendance
    {
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        $site = $employee->workSite;

        if ($employee->status !== 'active') {
            throw ValidationException::withMessages([
                'employee' => 'Status karyawan tidak aktif.',
            ]);
        }

        if ($site === null || ! $site->is_active) {
            throw ValidationException::withMessages([
                'work_site' => 'Akun karyawan belum memiliki lokasi kerja aktif.',
            ]);
        }

        if ($this->distanceInMeters($latitude, $longitude, $site) > $site->radius_meters) {
            throw ValidationException::withMessages([
                'latitude' => 'Anda berada di luar radius lokasi absensi yang diizinkan.',
            ]);
        }

        $verification = $this->vision->verify(
            $employee->id,
            (string) $selfie->get(),
            filename: $selfie->getClientOriginalName(),
        );

        if (! ($verification['is_live'] ?? false)) {
            throw ValidationException::withMessages([
                'selfie' => 'Verifikasi liveness gagal. Gunakan wajah asli, bukan foto atau layar.',
            ]);
        }

        if (! ($verification['is_match'] ?? false)) {
            throw ValidationException::withMessages([
                'selfie' => 'Wajah tidak cocok dengan data karyawan.',
            ]);
        }

        $path = $selfie->store('attendances/'.now()->format('Y/m/d'), 's3');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Bukti absensi tidak berhasil disimpan.');
        }

        try {
            return DB::transaction(function () use ($employee, $data, $site, $path, $verification): Attendance {
                Employee::query()->lockForUpdate()->findOrFail($employee->id);

                $attendance = Attendance::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('attendance_date', now()->toDateString())
                    ->first() ?? new Attendance([
                        'employee_id' => $employee->id,
                        'attendance_date' => now()->toDateString(),
                    ]);

                if ($attendance->exists && $attendance->check_out_at !== null) {
                    throw ValidationException::withMessages([
                        'attendance' => 'Absensi hari ini sudah selesai.',
                    ]);
                }

                $attendance->fill([
                    'location_label' => $site->name,
                    'selfie_path' => $path,
                    'face_confidence' => $verification['confidence'] ?? null,
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                ]);

                if ($attendance->exists) {
                    $attendance->check_out_at = now();
                } else {
                    $attendance->check_in_at = now();
                    $attendance->status = 'present';
                }

                $attendance->save();

                return $attendance->refresh();
            });
        } catch (Throwable $exception) {
            Storage::disk('s3')->delete($path);

            throw $exception;
        }
    }

    private function distanceInMeters(float $latitude, float $longitude, WorkSite $site): float
    {
        $earthRadius = 6371000.0;

        $deltaLat = deg2rad($site->latitude - $latitude);
        $deltaLon = deg2rad($site->longitude - $longitude);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($site->latitude)) * sin($deltaLon / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
