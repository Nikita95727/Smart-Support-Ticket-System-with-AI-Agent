<?php

declare(strict_types=1);

namespace App\Adapters\Ai;

use App\Contracts\Ai\AiProviderAdapterInterface;
use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketUrgency;

class MockAiAdapter implements AiProviderAdapterInterface
{
    public function __construct(
        private readonly int $delayMs = 500,
    ) {
    }

    public function complete(string $systemPrompt, string $userContent): string
    {
        if ($this->delayMs > 0) {
            usleep($this->delayMs * 1000);
        }

        $category = $this->inferCategory($userContent);
        $sentiment = $this->inferSentiment($userContent);
        $urgency = $this->inferUrgency($sentiment);

        return json_encode([
            'category' => $category->value,
            'sentiment' => $sentiment->value,
            'reply' => 'Thank you for contacting support. We have received your request. Our team will respond within 24 hours.',
            'urgency' => $urgency->value,
        ]);
    }

    private function inferCategory(string $text): TicketCategory
    {
        $lower = strtolower($text);
        if (str_contains($lower, 'bill') || str_contains($lower, 'payment') || str_contains($lower, 'invoice')) {
            return TicketCategory::Billing;
        }
        if (str_contains($lower, 'error') || str_contains($lower, 'bug') || str_contains($lower, 'login')) {
            return TicketCategory::Technical;
        }
        return TicketCategory::General;
    }

    private function inferSentiment(string $text): TicketSentiment
    {
        $lower = strtolower($text);
        $negative = ['angry', 'frustrated', 'terrible', 'awful'];
        $positive = ['thank', 'great', 'appreciate'];
        foreach ($negative as $word) {
            if (str_contains($lower, $word)) {
                return TicketSentiment::Negative;
            }
        }
        foreach ($positive as $word) {
            if (str_contains($lower, $word)) {
                return TicketSentiment::Positive;
            }
        }
        return TicketSentiment::Neutral;
    }

    private function inferUrgency(TicketSentiment $sentiment): TicketUrgency
    {
        return match ($sentiment) {
            TicketSentiment::Negative => TicketUrgency::High,
            TicketSentiment::Positive => TicketUrgency::Low,
            default => TicketUrgency::Medium,
        };
    }
}
