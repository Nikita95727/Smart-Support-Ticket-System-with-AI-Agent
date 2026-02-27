<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use App\Exceptions\Ai\AiProviderException;
use App\Exceptions\Ai\AiRateLimitException;
use Illuminate\Support\Facades\Log;

class AiManager
{
    private const REQUEST_LOG_MAX_LENGTH = 1000;

    /**
     * @param array<string, AiProviderAdapterInterface> $adapters
     * @param array<int, string> $chain
     */
    public function __construct(
        private readonly array $adapters,
        private readonly array $chain,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function complete(string $systemPrompt, string $userContent, array $context = []): string
    {
        $lastException = null;
        $logDebug = config('ai.log_debug', false);

        foreach ($this->chain as $providerName) {
            $adapter = $this->adapters[$providerName] ?? null;
            if ($adapter === null) {
                Log::debug('AI provider not configured, skipping', array_merge($context, [
                    'provider' => $providerName,
                ]));
                continue;
            }

            $requestMeta = [
                'system_prompt_length' => strlen($systemPrompt),
                'user_content_length' => strlen($userContent),
            ];
            if ($logDebug) {
                $requestMeta['user_content'] = $this->truncate($userContent, self::REQUEST_LOG_MAX_LENGTH);
            }

            Log::info('AI request', array_merge($context, [
                'provider' => $providerName,
                'request' => $requestMeta,
            ]));

            $start = microtime(true);

            try {
                $response = $adapter->complete($systemPrompt, $userContent);

                $latencyMs = (int) ((microtime(true) - $start) * 1000);
                $responseMeta = [
                    'provider' => $providerName,
                    'response_length' => strlen($response),
                    'latency_ms' => $latencyMs,
                    'status' => 'success',
                ];
                if ($logDebug) {
                    $responseMeta['response'] = $this->truncate($response, self::REQUEST_LOG_MAX_LENGTH);
                }

                Log::info('AI response', array_merge($context, $responseMeta));

                return $response;
            } catch (AiRateLimitException $e) {
                $lastException = $e;
                Log::warning('AI provider rate limited, trying next', array_merge($context, [
                    'provider' => $providerName,
                    'retry_after_seconds' => $e->retryAfterSeconds,
                    'status_code' => $e->statusCode,
                ]));
            } catch (AiProviderException $e) {
                $lastException = $e;
                Log::warning('AI provider error, trying next', array_merge($context, [
                    'provider' => $providerName,
                    'message' => $e->getMessage(),
                    'status_code' => $e->statusCode,
                ]));
            } catch (\Throwable $e) {
                $lastException = $e;
                Log::warning('AI provider unexpected failure', array_merge($context, [
                    'provider' => $providerName,
                    'message' => $e->getMessage(),
                    'exception' => $e::class,
                ]));
            }
        }

        Log::error('All AI providers failed', array_merge($context, [
            'attempted_providers' => $this->chain,
            'last_error' => $lastException?->getMessage(),
            'last_exception_class' => $lastException ? $lastException::class : null,
        ]));

        throw $lastException ?? new \RuntimeException('No AI providers configured');
    }

    private function truncate(string $value, int $maxLength): string
    {
        if (strlen($value) <= $maxLength) {
            return $value;
        }
        return substr($value, 0, $maxLength) . '...[truncated]';
    }
}
