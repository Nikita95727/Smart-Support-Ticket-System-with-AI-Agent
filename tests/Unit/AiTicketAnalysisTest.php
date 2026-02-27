<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\AiTicketAnalysis;
use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketUrgency;
use PHPUnit\Framework\TestCase;

class AiTicketAnalysisTest extends TestCase
{
    public function test_from_array_maps_valid_data(): void
    {
        $dto = AiTicketAnalysis::fromArray([
            'category' => 'Technical',
            'sentiment' => 'Negative',
            'reply' => 'We will investigate.',
            'urgency' => 'High',
        ]);

        $this->assertSame(TicketCategory::Technical, $dto->category);
        $this->assertSame(TicketSentiment::Negative, $dto->sentiment);
        $this->assertSame(TicketUrgency::High, $dto->urgency);
        $this->assertSame('We will investigate.', $dto->reply);
    }

    public function test_from_array_uses_defaults_for_missing_keys(): void
    {
        $dto = AiTicketAnalysis::fromArray([]);

        $this->assertSame(TicketCategory::General, $dto->category);
        $this->assertSame(TicketSentiment::Neutral, $dto->sentiment);
        $this->assertSame(TicketUrgency::Medium, $dto->urgency);
        $this->assertSame('', $dto->reply);
    }

    public function test_to_array_returns_scalar_values(): void
    {
        $dto = new AiTicketAnalysis(
            category: TicketCategory::Billing,
            sentiment: TicketSentiment::Positive,
            reply: 'Thank you!',
            urgency: TicketUrgency::Low,
        );

        $this->assertSame([
            'category' => 'Billing',
            'sentiment' => 'Positive',
            'reply' => 'Thank you!',
            'urgency' => 'Low',
        ], $dto->toArray());
    }

    public function test_defaults_returns_safe_fallback(): void
    {
        $dto = AiTicketAnalysis::defaults();

        $this->assertSame(TicketCategory::General, $dto->category);
        $this->assertSame(TicketSentiment::Neutral, $dto->sentiment);
        $this->assertSame(TicketUrgency::Medium, $dto->urgency);
        $this->assertNotEmpty($dto->reply);
    }
}
