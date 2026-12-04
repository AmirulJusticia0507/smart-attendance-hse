<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\VisionServiceException;
use App\Services\VisionService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisionServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.vision.url', 'http://vision.test');
        config()->set('services.vision.key', 'secret-key');
        config()->set('services.vision.timeout', 5);
    }

    public function test_enroll_mengirim_token_internal_dan_mengembalikan_embedding(): void
    {
        Http::fake([
            'vision.test/api/v1/face/enroll' => Http::response([
                'embedding' => [0.1, 0.2],
                'dimensions' => 2,
                'model_version' => 'buffalo_l',
            ]),
        ]);

        $result = app(VisionService::class)->enroll('binary-image', 'face.jpg');

        $this->assertSame([0.1, 0.2], $result['embedding']);
        $this->assertSame(2, $result['dimensions']);

        Http::assertSent(function (Request $request): bool {
            return str_ends_with($request->url(), '/api/v1/face/enroll')
                && $request->hasHeader('X-Internal-Token', 'secret-key');
        });
    }

    public function test_verify_mengirim_embedding_referensi(): void
    {
        Http::fake([
            'vision.test/api/v1/face/verify' => Http::response([
                'is_match' => true,
                'confidence' => 0.91,
                'liveness_score' => 0.88,
                'is_live' => true,
                'threshold' => 0.45,
            ]),
        ]);

        $result = app(VisionService::class)->verify(12, 'binary-image', [0.1, 0.2]);

        $this->assertTrue($result['is_match']);
        $this->assertSame(0.91, $result['confidence']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://vision.test/api/v1/face/verify'
                && str_contains($request->body(), 'name="employee_id"');
        });
    }

    public function test_error_dari_vision_api_dilempar_sebagai_exception(): void
    {
        Http::fake([
            'vision.test/*' => Http::response(['detail' => 'boom'], 500),
        ]);

        $this->expectException(VisionServiceException::class);

        app(VisionService::class)->enroll('binary-image');
    }
}
