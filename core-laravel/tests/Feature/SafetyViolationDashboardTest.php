<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CctvCamera;
use App\Models\SafetyViolation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SafetyViolationDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        config()->set('filesystems.default', 's3');
    }

    public function test_halaman_pemantauan_menampilkan_pelanggaran(): void
    {
        $camera = $this->camera('Gerbang Utama', 'Lobby');
        $this->violation($camera, 'no-helmet', '2026-12-04 02:00:00');

        $this->actingAs(User::factory()->create(['role' => 'hr']))
            ->get(route('admin.safety-violations.index'))
            ->assertOk()
            ->assertSee('Pemantauan Pelanggaran K3')
            ->assertSee('Gerbang Utama')
            ->assertSee('no-helmet');
    }

    public function test_data_endpoint_memfilter_berdasarkan_kamera_dan_tanggal(): void
    {
        $lobby = $this->camera('Gerbang Utama', 'Lobby');
        $warehouse = $this->camera('Gudang', 'Belakang');

        $this->violation($lobby, 'no-helmet', '2026-12-04 02:00:00');
        $this->violation($lobby, 'no-vest', '2026-11-01 09:00:00');
        $this->violation($warehouse, 'no-helmet', '2026-12-04 05:00:00');

        $response = $this->actingAs(User::factory()->create(['role' => 'hr']))
            ->getJson(route('admin.safety-violations.data', [
                'camera_id' => $lobby->id,
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-05',
            ]));

        $response->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.camera_id', $lobby->id);
        $response->assertJsonPath('data.0.violation_type', 'no-helmet');
    }

    public function test_data_endpoint_memfilter_status(): void
    {
        $camera = $this->camera('Gerbang Utama', 'Lobby');
        $this->violation($camera, 'no-helmet', '2026-12-04 02:00:00', 'open');
        $this->violation($camera, 'no-vest', '2026-12-04 03:00:00', 'resolved');

        $this->actingAs(User::factory()->create(['role' => 'hr']))
            ->getJson(route('admin.safety-violations.data', ['status' => 'resolved']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'resolved');
    }

    public function test_filter_kamera_harus_valid(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'hr']))
            ->getJson(route('admin.safety-violations.data', ['camera_id' => 999_999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('camera_id');
    }

    private function camera(string $name, string $location): CctvCamera
    {
        return CctvCamera::query()->create([
            'name' => $name,
            'location' => $location,
            'rtsp_url' => 'rtsp://camera/stream',
            'is_active' => true,
        ]);
    }

    private function violation(
        CctvCamera $camera,
        string $type,
        string $detectedAt,
        string $status = 'open',
    ): SafetyViolation {
        return SafetyViolation::query()->create([
            'cctv_camera_id' => $camera->id,
            'track_id' => '42',
            'violation_type' => $type,
            'confidence' => 0.9,
            'detected_at' => $detectedAt,
            'evidence_path' => 'safety-violations/evidence.jpg',
            'status' => $status,
        ]);
    }
}
