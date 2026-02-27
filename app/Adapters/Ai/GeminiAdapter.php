<?php

declare(strict_types=1);

namespace App\Adapters\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use Illuminate\Support\Facades\Http;

class GeminiAdapter implements AiProviderAdapterInterface
{
    public function __construct(
        private readonly string $url,
        private readonly string $model,
        private readonly ?string $apiKey = null,
    ) {
    }

    public function complete(string $systemPrompt, string $userContent): string
    {
        $endpoint = rtrim($this->url, '/') . '/' . $this->model . ':generateContent?key=' . $this->apiKey;

        $response = Http::timeout(60)
            ->post($endpoint, [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $userContent],
                        ],
                    ],
                ],
                'generationConfig' => ['temperature' => 0.3],
            ]);

        $response->throw();

        $parts = $response->json('candidates.0.content.parts');
        $text = $parts[0]['text'] ?? '';

        return is_string($text) ? $text : '';
    }
}
