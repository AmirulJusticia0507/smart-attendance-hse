<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\WorkSite;
use Illuminate\Database\Seeder;

class WorkSiteSeeder extends Seeder
{
    public function run(): void
    {
        WorkSite::query()->updateOrCreate(
            ['name' => env('DEMO_WORK_SITE_NAME', 'Kantor Pusat')],
            [
                'latitude' => (float) env('DEMO_WORK_SITE_LAT', '-6.200000'),
                'longitude' => (float) env('DEMO_WORK_SITE_LNG', '106.816666'),
                'radius_meters' => (int) env('DEMO_WORK_SITE_RADIUS', 100),
                'is_active' => true,
            ],
        );
    }
}
