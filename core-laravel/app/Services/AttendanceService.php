<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private readonly VisionService $vision)
    {
    }

    /**
     * @param  array{latitude: float|string, longitude: float|string, location_label?: string|null}  $data
     */
    public function record(Employee $employee, array $data, UploadedFile $selfie): Attendance
    {
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        $office = $this->matchOffice($latitude, $longitude);

        $reference = $employee->faceEmbeddings()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if ($reference === null) {
            throw ValidationException::withMessages([
                'selfie' => 'Wajah karyawan belum terdaftar. Lakukan enrollment terlebih dahulu.',
            ]);
        }

        $verification = $this->vision->verify(
            $employee->id,
            (string) $selfie->get(),
            $reference->embedding,
            $selfie->getClientOriginalName(),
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

        return DB::transaction(function () use ($employee, $data, $office, $path, $verification): Attendance {
            $attendance = Attendance::query()->firstOrNew([
                'employee_id' => $employee->id,
                'attendance_date' => now()->toDateString(),
            ]);

            $attendance->fill([
                'location_label' => $data['location_label'] ?? $office['name'],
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
    }

    /**
     * @return array{name: string, latitude: float, longitude: float, radius_meters: int}
     */
    private function matchOffice(float $latitude, float $longitude): array
    {
        /** @var array<int, array{name: string, latitude: float, longitude: float, radius_meters: int}> $offices */
        $offices = config('attendance.offices', []);

        foreach ($offices as $office) {
            $distance = $this->distanceInMeters(
                $latitude,
                $longitude,
                (float) $office['latitude'],
                (float) $office['longitude'],
            );

            if ($distance <= (float) $office['radius_meters']) {
                return $office;
            }
        }

        throw ValidationException::withMessages([
            'latitude' => 'Anda berada di luar radius lokasi absensi yang diizinkan.',
        ]);
    }

    private function distanceInMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000.0;

        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($deltaLon / 2) ** 2;

        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}
