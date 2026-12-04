<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GriphubService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GriphubServiceTest extends TestCase
{
    public function test_chat_uses_openai_compatible_endpoint(): void
    {
        config()->set('services.griphub.api_key', 'test-key');
        config()->set('services.griphub.model', 'test-model');
        config()->set('services.griphub.base_url', 'https://griphub.test/v1');

        Http::fake([
            'griphub.test/*' => Http::response(['choices' => [['message' => ['content' => 'Hi']]]]),
        ]);

        $result = app(GriphubService::class)->chat([
            ['role' => 'user', 'content' => 'Hello'],
        ]);

        $this->assertSame('Hi', $result['choices'][0]['message']['content']);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://griphub.test/v1/chat/completions'
            && $request->header('Authorization') === ['Bearer test-key']
            && $request['model'] === 'test-model');
    }

    public function test_image_generation_does_not_require_chat_model(): void
    {
        config()->set('services.griphub.api_key', 'test-key');
        config()->set('services.griphub.model', null);
        config()->set('services.griphub.image_model', 'gpt-image');
        config()->set('services.griphub.base_url', 'https://griphub.test/v1');

        Http::fake([
            'griphub.test/*' => Http::response(['data' => [['b64_json' => 'encoded']]]),
        ]);

        $result = app(GriphubService::class)->generateImage('A blue paper plane');

        $this->assertSame('encoded', $result['data'][0]['b64_json']);
    }
}
