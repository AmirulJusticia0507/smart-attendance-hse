<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Lokasi Absensi (Geofencing)
    |--------------------------------------------------------------------------
    |
    | Daftar kantor/proyek yang diizinkan. Absensi ditolak jika koordinat
    | karyawan berada di luar radius semua lokasi di bawah ini.
    |
    */

    'offices' => [
        [
            'name' => env('ATTENDANCE_OFFICE_NAME', 'Kantor Pusat'),
            'latitude' => (float) env('ATTENDANCE_OFFICE_LAT', '-6.200000'),
            'longitude' => (float) env('ATTENDANCE_OFFICE_LNG', '106.816666'),
            'radius_meters' => (int) env('ATTENDANCE_OFFICE_RADIUS', 100),
        ],
    ],

];
