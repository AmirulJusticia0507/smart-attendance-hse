<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendSafetyViolationAlert;
use App\Models\CctvCamera;
use App\Models\SafetyViolation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SendSafetyViolationAlertTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('s3');
        config()->set('filesystems.default', 's3');
        config()->set('services.hse_telegram.bot_token', 'bot-token');
        config()->set('services.hse_telegram.chat_id', '-100123');
    }

    public function test_mengirim_foto_bukti_ke_telegram(): void
    {
        $violation = $this->violation();

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true]),
        ]);

        (new SendSafetyViolationAlert($violation->id))->handle();

        Http::assertSent(function (Request $request): bool {
            $parts = collect($request->data())->keyBy('name');

            return str_contains($request->url(), '/sendPhoto')
                && data_get($parts, 'chat_id.contents') === '-100123'
                && str_contains((string) data_get($parts, 'caption.contents'), 'Tidak memakai helm')
                && data_get($parts, 'photo.contents') === 'jpeg-bytes';
        });
    }

    public function test_melewati_pengiriman_jika_kredensial_belum_diisi(): void
    {
        config()->set('services.hse_telegram.bot_token');
        config()->set('services.hse_telegram.chat_id');

        Http::fake();

        (new SendSafetyViolationAlert($this->violation()->id))->handle();

        Http::assertNothingSent();
    }

    public function test_tidak_gagal_jika_pelanggaran_sudah_dihapus(): void
    {
        Http::fake();

        (new SendSafetyViolationAlert(999_999))->handle();

        Http::assertNothingSent();
    }

    public function test_melempar_exception_jika_telegram_menolak(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => false], 500),
        ]);

        $this->expectException(\RuntimeException::class);

        (new SendSafetyViolationAlert($this->violation()->id))->handle();
    }

    private function violation(): SafetyViolation
    {
        $camera = CctvCamera::query()->create([
            'name' => 'Gerbang Utama',
            'location' => 'Lobby',
            'rtsp_url' => 'rtsp://camera/stream',
            'is_active' => true,
        ]);

        Storage::disk('s3')->put('safety-violations/2026/12/04/evidence.jpg', 'jpeg-bytes');

        return SafetyViolation::query()->create([
            'cctv_camera_id' => $camera->id,
            'track_id' => '42',
            'violation_type' => 'no-helmet',
            'confidence' => 0.91,
            'detected_at' => now(),
            'evidence_path' => 'safety-violations/2026/12/04/evidence.jpg',
            'status' => 'open',
        ]);
    }
}
