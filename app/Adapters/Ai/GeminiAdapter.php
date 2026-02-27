<?php

declare(strict_types=1);

namespace App\Adapters\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use App\Exceptions\Ai\AiProviderException;
use App\Exceptions\Ai\AiRateLimitException;
use Illuminate\Http\Client\RequestException;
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

        try {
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

            if ($response->status() === 429) {
                $retryAfter = (int) $response->header('Retry-After') ?: null;
                throw new AiRateLimitException('gemini', $retryAfter);
            }

            if ($response->status() === 401 || $response->status() === 403) {
                throw new AiProviderException(
                    'Authentication failed for Gemini: ' . $response->body(),
                    'gemini',
                    $response->status(),
                );
            }

            $response->throw();

            $parts = $response->json('candidates.0.content.parts');
            $text = $parts[0]['text'] ?? '';

            return is_string($text) ? $text : '';
        } catch (AiProviderException $e) {
            throw $e;
        } catch (RequestException $e) {
            throw new AiProviderException(
                'Gemini request failed: ' . $e->getMessage(),
                'gemini',
                $e->response?->status() ?? 0,
                $e,
            );
        }
    }
}
