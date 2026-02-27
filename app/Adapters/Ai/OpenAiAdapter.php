<?php

declare(strict_types=1);

namespace App\Adapters\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use Illuminate\Support\Facades\Http;

class OpenAiAdapter implements AiProviderAdapterInterface
{
    public function __construct(
        private readonly string $url,
        private readonly string $model,
        private readonly ?string $apiKey = null,
    ) {
    }

    public function complete(string $systemPrompt, string $userContent): string
    {
        $response = Http::withToken($this->apiKey ?? '')
            ->timeout(60)
            ->post($this->url, [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userContent],
                ],
                'temperature' => 0.3,
            ]);

        $response->throw();

        $content = $response->json('choices.0.message.content');

        return is_string($content) ? $content : '';
    }
}
