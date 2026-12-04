<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\VisionServiceException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class VisionService
{
    public function __construct(
        private readonly ?string $baseUrl = null,
        private readonly ?string $apiKey = null,
        private readonly ?int $timeout = null,
        private readonly int $retries = 2,
        private readonly int $retryDelayMs = 200,
    ) {}

    /**
     * Kirim foto karyawan ke Vision API dan dapatkan embedding 512-d.
     *
     * @return array{embedding: array<int, float>, dimensions: int, model_version: string, quality_score?: float}
     */
    public function enroll(string $image, string $filename = 'face.jpg'): array
    {
        $response = $this->request()
            ->attach('image', $image, $filename)
            ->post('/api/v1/face/enroll');

        return $this->decode($response);
    }

    /**
     * Verifikasi selfie terhadap embedding referensi karyawan.
     *
     * @param  array<int, float>|null  $referenceEmbedding
     * @return array{is_match: bool, confidence: float, liveness_score: float, is_live: bool, threshold: float}
     */
    public function verify(
        int $employeeId,
        string $image,
        ?array $referenceEmbedding = null,
        string $filename = 'face.jpg',
    ): array {
        $payload = ['employee_id' => $employeeId];

        if ($referenceEmbedding !== null) {
            $payload['reference_embedding'] = json_encode(
                $referenceEmbedding,
                JSON_THROW_ON_ERROR
            );
        }

        $response = $this->request()
            ->attach('image', $image, $filename)
            ->post('/api/v1/face/verify', $payload);

        return $this->decode($response);
    }

    private function request(): PendingRequest
    {
        $this->ensureConfigured();

        return Http::baseUrl((string) $this->resolveBaseUrl())
            ->acceptJson()
            ->withHeaders(['X-Internal-Token' => (string) $this->resolveApiKey()])
            ->timeout($this->timeout ?? (int) config('services.vision.timeout', 15))
            ->retry($this->retries, $this->retryDelayMs, throw: false);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            throw new VisionServiceException(sprintf('Vision API gagal (%d).', $response->status()));
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new VisionServiceException('Vision API mengembalikan respons yang tidak valid.');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function ensureConfigured(): void
    {
        if (blank($this->resolveBaseUrl()) || blank($this->resolveApiKey())) {
            throw new VisionServiceException(
                'VISION_API_URL dan VISION_API_KEY harus dikonfigurasi.'
            );
        }
    }

    private function resolveBaseUrl(): string
    {
        return (string) ($this->baseUrl ?? config('services.vision.url', ''));
    }

    private function resolveApiKey(): string
    {
        return (string) ($this->apiKey ?? config('services.vision.key', ''));
    }
}
