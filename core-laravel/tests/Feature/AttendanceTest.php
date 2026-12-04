<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Models\WorkSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');

        config()->set('services.vision.url', 'http://vision.test');
        config()->set('services.vision.key', 'secret-key');
    }

    public function test_absensi_berhasil_di_dalam_geofence(): void
    {
        [$user, $employee] = $this->employeeWithFace();

        Http::fake([
            'vision.test/*' => Http::response([
                'is_match' => true,
                'confidence' => 0.92,
                'liveness_score' => 0.95,
                'is_live' => true,
                'threshold' => 0.45,
            ]),
        ]);

        Sanctum::actingAs($user, ['attendance:create']);

        $response = $this->post('/api/attendance', [
            'action' => 'check_in',
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'latitude' => -6.2,
            'longitude' => 106.8,
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'present')
            ->assertJsonPath('data.location_label', 'Kantor Pusat');

        $attendance = $employee->attendances()->firstOrFail();

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'status' => 'present',
        ]);
        Storage::disk('s3')->assertExists($attendance->selfie_path);
    }

    public function test_check_out_pada_absensi_kedua(): void
    {
        [$user] = $this->employeeWithFace();

        Http::fake([
            'vision.test/*' => Http::response([
                'is_match' => true,
                'confidence' => 0.92,
                'liveness_score' => 0.95,
                'is_live' => true,
                'threshold' => 0.45,
            ]),
        ]);

        Sanctum::actingAs($user, ['attendance:create']);

        $payload = [
            'action' => 'check_in',
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'latitude' => -6.2,
            'longitude' => 106.8,
        ];

        $this->post('/api/attendance', $payload, ['Accept' => 'application/json'])->assertCreated();

        $payload['action'] = 'check_out';

        $this->post('/api/attendance', $payload, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.check_out_at', fn ($value) => $value !== null);

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_absensi_ditolak_di_luar_geofence(): void
    {
        [$user] = $this->employeeWithFace();

        Http::fake();

        Sanctum::actingAs($user, ['attendance:create']);

        $response = $this->post('/api/attendance', [
            'action' => 'check_in',
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'latitude' => -6.3,
            'longitude' => 106.9,
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('latitude');

        Http::assertNothingSent();
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_absensi_ditolak_jika_liveness_gagal(): void
    {
        [$user] = $this->employeeWithFace();

        Http::fake([
            'vision.test/*' => Http::response([
                'is_match' => true,
                'confidence' => 0.92,
                'liveness_score' => 0.10,
                'is_live' => false,
                'threshold' => 0.45,
            ]),
        ]);

        Sanctum::actingAs($user, ['attendance:create']);

        $response = $this->post('/api/attendance', [
            'action' => 'check_in',
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'latitude' => -6.2,
            'longitude' => 106.8,
        ], ['Accept' => 'application/json']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('selfie');

        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_absensi_butuh_autentikasi(): void
    {
        $response = $this->postJson('/api/attendance', []);

        $response->assertUnauthorized();
    }

    /**
     * @return array{0: User, 1: Employee}
     */
    private function employeeWithFace(): array
    {
        $user = User::factory()->create();

        $site = WorkSite::query()->create([
            'name' => 'Kantor Pusat',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'work_site_id' => $site->id,
            'employee_code' => 'EMP-0001',
            'full_name' => 'Budi Santoso',
            'department' => 'HSE',
            'status' => 'active',
        ]);

        $employee->faceEmbeddings()->create([
            'embedding' => [0.1, 0.2, 0.3],
            'is_active' => true,
        ]);

        return [$user, $employee];
    }
}
