<?php

declare(strict_types=1);

namespace App\Adapters\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use App\Exceptions\Ai\AiProviderException;
use App\Exceptions\Ai\AiRateLimitException;
use Illuminate\Http\Client\RequestException;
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
        try {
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

            if ($response->status() === 429) {
                $retryAfter = (int) $response->header('Retry-After') ?: null;
                throw new AiRateLimitException('openai', $retryAfter);
            }

            if ($response->status() === 401 || $response->status() === 403) {
                throw new AiProviderException(
                    'Authentication failed for OpenAI: ' . $response->body(),
                    'openai',
                    $response->status(),
                );
            }

            $response->throw();

            $content = $response->json('choices.0.message.content');

            return is_string($content) ? $content : '';
        } catch (AiProviderException $e) {
            throw $e;
        } catch (RequestException $e) {
            throw new AiProviderException(
                'OpenAI request failed: ' . $e->getMessage(),
                'openai',
                $e->response?->status() ?? 0,
                $e,
            );
        }
    }
}
