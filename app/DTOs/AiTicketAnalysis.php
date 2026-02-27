<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketUrgency;

readonly class AiTicketAnalysis
{
    public function __construct(
        public TicketCategory $category,
        public TicketSentiment $sentiment,
        public string $reply,
        public TicketUrgency $urgency,
    ) {
    }

    public static function fromArray(array $data): self
    {
        $category = TicketCategory::tryFrom($data['category'] ?? '') ?? TicketCategory::General;
        $sentiment = TicketSentiment::tryFrom($data['sentiment'] ?? '') ?? TicketSentiment::Neutral;
        $urgency = TicketUrgency::tryFrom($data['urgency'] ?? '') ?? TicketUrgency::Medium;

        return new self(
            category: $category,
            sentiment: $sentiment,
            reply: $data['reply'] ?? '',
            urgency: $urgency,
        );
    }

    public static function defaults(): self
    {
        return new self(
            category: TicketCategory::General,
            sentiment: TicketSentiment::Neutral,
            reply: 'We have received your request. Our team will get back to you shortly.',
            urgency: TicketUrgency::Medium,
        );
    }

    public function toArray(): array
    {
        return [
            'category' => $this->category->value,
            'sentiment' => $this->sentiment->value,
            'reply' => $this->reply,
            'urgency' => $this->urgency->value,
        ];
    }
}
