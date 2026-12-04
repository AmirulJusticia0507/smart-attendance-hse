<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GriphubService
{
    /**
     * @param  array<int, array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    public function chat(array $messages, ?string $model = null): array
    {
        $response = $this->client()->post('/chat/completions', [
            'model' => $model ?: config('services.griphub.model'),
            'messages' => $messages,
        ]);

        return $this->decode($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function generateImage(
        string $prompt,
        ?string $model = null,
        string $size = '1024x1024',
    ): array {
        $response = $this->client(false)->post('/images/generations', [
            'model' => $model ?: config('services.griphub.image_model'),
            'prompt' => $prompt,
            'size' => $size,
        ]);

        return $this->decode($response);
    }

    private function client(bool $requiresChatModel = true): PendingRequest
    {
        $apiKey = (string) config('services.griphub.api_key', '');

        if ($apiKey === '') {
            throw new RuntimeException('GRIPHUB_API_KEY belum dikonfigurasi.');
        }

        if ($requiresChatModel && (string) config('services.griphub.model', '') === '') {
            throw new RuntimeException('GRIPHUB_MODEL belum dikonfigurasi.');
        }

        return Http::baseUrl((string) config('services.griphub.base_url'))
            ->acceptJson()
            ->withToken($apiKey)
            ->timeout((int) config('services.griphub.timeout', 60));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $response->throw();

        /** @var array<string, mixed> $payload */
        $payload = $response->json();

        return $payload;
    }
}
