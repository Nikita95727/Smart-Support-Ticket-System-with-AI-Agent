<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\Ai\AiProviderAdapterInterface;
use App\Exceptions\Ai\AiRateLimitException;
use App\Services\Ai\AiManager;
use Tests\TestCase;

class AiManagerFallbackTest extends TestCase
{
    public function test_fallback_to_second_provider_when_first_rate_limited(): void
    {
        $rateLimited = $this->createMock(AiProviderAdapterInterface::class);
        $rateLimited->method('complete')
            ->willThrowException(new AiRateLimitException('openai', 60));

        $success = $this->createMock(AiProviderAdapterInterface::class);
        $success->method('complete')
            ->willReturn('{"category":"Billing","sentiment":"Neutral","reply":"Thanks.","urgency":"Medium"}');

        $manager = new AiManager(
            ['openai' => $rateLimited, 'mock' => $success],
            ['openai', 'mock'],
        );

        $result = $manager->complete('system', 'Wrong charge', ['ticket_id' => 1]);

        $this->assertStringContainsString('Billing', $result);
    }

    public function test_throws_when_all_providers_fail(): void
    {
        $failing = $this->createMock(AiProviderAdapterInterface::class);
        $failing->method('complete')
            ->willThrowException(new \RuntimeException('API down'));

        $manager = new AiManager(
            ['p1' => $failing, 'p2' => clone $failing],
            ['p1', 'p2'],
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('API down');

        $manager->complete('system', 'content', ['ticket_id' => 1]);
    }
}
