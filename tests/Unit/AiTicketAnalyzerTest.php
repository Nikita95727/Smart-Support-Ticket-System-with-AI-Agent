<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\AiTicketAnalysis;
use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketUrgency;
use App\Services\Ai\AiTicketAnalyzer;
use App\Services\Ai\AiManager;
use PHPUnit\Framework\TestCase;

class AiTicketAnalyzerTest extends TestCase
{
    public function test_analyze_parses_valid_json_response(): void
    {
        $json = json_encode([
            'category' => 'Technical',
            'sentiment' => 'Negative',
            'reply' => 'We will fix this shortly.',
            'urgency' => 'High',
        ]);

        $manager = $this->createMock(AiManager::class);
        $manager->method('complete')->willReturn($json);

        $analyzer = new AiTicketAnalyzer($manager);
        $result = $analyzer->analyze('My app crashes on login');

        $this->assertSame(TicketCategory::Technical, $result->category);
        $this->assertSame(TicketSentiment::Negative, $result->sentiment);
        $this->assertSame(TicketUrgency::High, $result->urgency);
        $this->assertSame('We will fix this shortly.', $result->reply);
    }

    public function test_analyze_strips_markdown_code_blocks(): void
    {
        $json = "```json\n" . json_encode([
            'category' => 'Billing',
            'sentiment' => 'Neutral',
            'reply' => 'Checking your invoice.',
            'urgency' => 'Medium',
        ]) . "\n```";

        $manager = $this->createMock(AiManager::class);
        $manager->method('complete')->willReturn($json);

        $analyzer = new AiTicketAnalyzer($manager);
        $result = $analyzer->analyze('Wrong charge on invoice');

        $this->assertSame(TicketCategory::Billing, $result->category);
        $this->assertSame(TicketSentiment::Neutral, $result->sentiment);
    }

    public function test_analyze_falls_back_to_defaults_on_invalid_json(): void
    {
        $manager = $this->createMock(AiManager::class);
        $manager->method('complete')->willReturn('not a json string');

        $analyzer = new AiTicketAnalyzer($manager);
        $result = $analyzer->analyze('Some ticket');

        $this->assertSame(TicketCategory::General, $result->category);
        $this->assertSame(TicketSentiment::Neutral, $result->sentiment);
        $this->assertSame(TicketUrgency::Medium, $result->urgency);
    }

    public function test_analyze_falls_back_on_invalid_enum_values(): void
    {
        $json = json_encode([
            'category' => 'InvalidCategory',
            'sentiment' => 'Positive',
            'reply' => 'Thanks!',
            'urgency' => 'Low',
        ]);

        $manager = $this->createMock(AiManager::class);
        $manager->method('complete')->willReturn($json);

        $analyzer = new AiTicketAnalyzer($manager);
        $result = $analyzer->analyze('Test');

        $this->assertSame(TicketCategory::General, $result->category);
        $this->assertSame(TicketSentiment::Neutral, $result->sentiment);
        $this->assertSame(TicketUrgency::Medium, $result->urgency);
    }
}
