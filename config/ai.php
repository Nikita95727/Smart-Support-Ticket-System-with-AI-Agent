<?php

declare(strict_types=1);

use App\Adapters\Ai\GeminiAdapter;
use App\Adapters\Ai\MockAiAdapter;
use App\Adapters\Ai\OpenAiAdapter;

return [
    'log_debug' => env('AI_LOG_DEBUG', false),
    'fallback_chain' => array_map('trim', explode(',', env('AI_FALLBACK_CHAIN', 'mock'))),
    'queue_tries' => (int) env('AI_QUEUE_TRIES', 3),
    'queue_backoff' => array_map('intval', explode(',', env('AI_QUEUE_BACKOFF', '60,120,300'))),

    'providers' => [
        'openai' => [
            'adapter' => OpenAiAdapter::class,
            'url' => env('AI_OPENAI_URL', 'https://api.openai.com/v1/chat/completions'),
            'model' => env('AI_OPENAI_MODEL', 'gpt-4'),
            'api_key' => env('AI_OPENAI_API_KEY'),
        ],
        'gemini' => [
            'adapter' => GeminiAdapter::class,
            'url' => env('AI_GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/models'),
            'model' => env('AI_GEMINI_MODEL', 'gemini-pro'),
            'api_key' => env('AI_GEMINI_API_KEY'),
        ],
        'mock' => [
            'adapter' => MockAiAdapter::class,
            'delay_ms' => (int) env('AI_MOCK_DELAY_MS', 500),
        ],
    ],
];
