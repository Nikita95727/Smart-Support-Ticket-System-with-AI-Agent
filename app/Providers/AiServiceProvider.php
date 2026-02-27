<?php

declare(strict_types=1);

namespace App\Providers;

use App\Adapters\Ai\GeminiAdapter;
use App\Adapters\Ai\MockAiAdapter;
use App\Adapters\Ai\OpenAiAdapter;
use App\Services\Ai\AiManager;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiManager::class, function () {
            $chain = config('ai.fallback_chain', ['mock']);
            $providersConfig = config('ai.providers', []);
            $adapters = [];

            foreach ($providersConfig as $name => $config) {
                $adapters[$name] = $this->createAdapter($name, $config);
            }

            return new AiManager($adapters, $chain);
        });
    }

    private function createAdapter(string $name, array $config): \App\Contracts\Ai\AiProviderAdapterInterface
    {
        $adapterClass = $config['adapter'] ?? MockAiAdapter::class;

        return match ($adapterClass) {
            MockAiAdapter::class => new MockAiAdapter($config['delay_ms'] ?? 500),
            OpenAiAdapter::class => new OpenAiAdapter(
                $config['url'] ?? '',
                $config['model'] ?? 'gpt-4',
                $config['api_key'] ?? null,
            ),
            GeminiAdapter::class => new GeminiAdapter(
                $config['url'] ?? '',
                $config['model'] ?? 'gemini-pro',
                $config['api_key'] ?? null,
            ),
            default => new MockAiAdapter(500),
        };
    }
}
