<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendSafetyViolationAlert;
use App\Models\CctvCamera;
use App\Models\SafetyViolation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SafetyViolationWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'internal-secret';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        config()->set('filesystems.default', 's3');
        config()->set('services.vision.key', self::TOKEN);
    }

    public function test_menolak_request_tanpa_token_internal(): void
    {
        $camera = $this->camera();

        $response = $this->postJson(
            '/api/internal/v1/safety-violations',
            $this->payload($camera),
        );

        $response->assertUnauthorized();
        $this->assertDatabaseCount('safety_violations', 0);
    }

    public function test_menolak_token_internal_yang_salah(): void
    {
        $camera = $this->camera();

        $response = $this->postJson(
            '/api/internal/v1/safety-violations',
            $this->payload($camera),
            ['X-Internal-Token' => 'token-palsu'],
        );

        $response->assertUnauthorized();
        $this->assertDatabaseCount('safety_violations', 0);
    }

    public function test_menolak_konfigurasi_token_lemah_di_production(): void
    {
        config()->set('app.env', 'production');
        config()->set('services.vision.key', 'local-development-key');

        $camera = $this->camera();

        $response = $this->postJson(
            '/api/internal/v1/safety-violations',
            $this->payload($camera),
            ['X-Internal-Token' => 'local-development-key'],
        );

        $response->assertServiceUnavailable();
        $this->assertDatabaseCount('safety_violations', 0);
    }

    public function test_menyimpan_pelanggaran_dan_mengantrekan_notifikasi(): void
    {
        Queue::fake();

        $camera = $this->camera();

        $response = $this->post(
            '/api/internal/v1/safety-violations',
            $this->payload($camera),
            ['X-Internal-Token' => self::TOKEN, 'Accept' => 'application/json'],
        );

        $response->assertCreated()
            ->assertJsonPath('data.camera_id', $camera->id)
            ->assertJsonPath('data.violation_type', 'no-helmet')
            ->assertJsonPath('data.status', 'open');

        $violation = SafetyViolation::query()->firstOrFail();

        $this->assertDatabaseHas('safety_violations', [
            'cctv_camera_id' => $camera->id,
            'violation_type' => 'no-helmet',
            'status' => 'open',
        ]);
        Storage::disk('s3')->assertExists($violation->evidence_path);

        Queue::assertPushed(
            SendSafetyViolationAlert::class,
            fn (SendSafetyViolationAlert $job): bool => $job->violationId === $violation->id,
        );

        $this->assertNotNull($camera->refresh()->last_seen_at);
    }

    public function test_menolak_jenis_pelanggaran_yang_tidak_dikenal(): void
    {
        Queue::fake();

        $camera = $this->camera();
        $payload = $this->payload($camera);
        $payload['violation_type'] = 'no-gloves';

        $response = $this->post(
            '/api/internal/v1/safety-violations',
            $payload,
            ['X-Internal-Token' => self::TOKEN, 'Accept' => 'application/json'],
        );

        $response->assertUnprocessable()->assertJsonValidationErrors('violation_type');
        $this->assertDatabaseCount('safety_violations', 0);
        Queue::assertNothingPushed();
    }

    public function test_menolak_kamera_yang_tidak_terdaftar(): void
    {
        Queue::fake();

        $camera = $this->camera();

        $response = $this->post(
            '/api/internal/v1/safety-violations',
            ['camera_id' => 999_999] + $this->payload($camera),
            ['X-Internal-Token' => self::TOKEN, 'Accept' => 'application/json'],
        );

        $response->assertUnprocessable()->assertJsonValidationErrors('camera_id');
        Queue::assertNothingPushed();
    }

    private function camera(): CctvCamera
    {
        return CctvCamera::query()->create([
            'name' => 'Gerbang Utama',
            'location' => 'Lobby',
            'rtsp_url' => 'rtsp://camera/stream',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CctvCamera $camera): array
    {
        return [
            'camera_id' => $camera->id,
            'track_id' => '42',
            'violation_type' => 'no-helmet',
            'confidence' => 0.91,
            'detected_at' => '2026-12-04T02:00:00+00:00',
            'evidence' => UploadedFile::fake()->image('evidence.jpg'),
        ];
    }
}
