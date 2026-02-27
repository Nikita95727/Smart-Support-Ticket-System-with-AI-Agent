<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\DTOs\AiTicketAnalysis;
use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketUrgency;
use App\Exceptions\Ai\AiMalformedResponseException;

class AiTicketAnalyzer
{
    private const SYSTEM_PROMPT = <<<PROMPT
You are a Helpful Customer Support Agent. Your task is to analyze support tickets and return a structured JSON response.

RULES:
1. Return ONLY valid JSON. No markdown, no code blocks, no backticks, no explanatory text.
2. The JSON must contain exactly these keys: "category", "sentiment", "reply", "urgency".
3. category: one of "Technical", "Billing", "General".
4. sentiment: one of "Positive", "Neutral", "Negative".
5. urgency: one of "Low", "Medium", "High", "Critical" (based on sentiment and content).
6. reply: a professional, empathetic draft response to the customer (plain text, 1-3 sentences).

Example output: {"category":"Technical","sentiment":"Neutral","reply":"Thank you for reaching out. We will investigate this issue.","urgency":"Medium"}
PROMPT;

    public function __construct(
        private readonly AiManager $aiManager,
    ) {
    }

    /**
     * @param array<string, mixed> $context
     */
    public function analyze(string $description, array $context = []): AiTicketAnalysis
    {
        $raw = $this->aiManager->complete(self::SYSTEM_PROMPT, $description, $context);
        $decoded = $this->parseAndValidate($raw);

        return AiTicketAnalysis::fromArray($decoded);
    }

    private function parseAndValidate(string $raw): array
    {
        $cleaned = preg_replace('/^```\w*\s*|\s*```$/m', '', trim($raw));
        $decoded = json_decode($cleaned, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw AiMalformedResponseException::invalidJson(
                $raw,
                json_last_error_msg() ?: null,
            );
        }

        $validationError = $this->validateSchema($decoded);
        if ($validationError !== null) {
            throw AiMalformedResponseException::invalidSchema($raw, $validationError);
        }

        return $decoded;
    }

    private function validateSchema(array $data): ?string
    {
        $category = $data['category'] ?? null;
        $sentiment = $data['sentiment'] ?? null;
        $urgency = $data['urgency'] ?? null;
        $reply = $data['reply'] ?? null;

        $validCategories = array_map(fn ($c) => $c->value, TicketCategory::cases());
        $validSentiments = array_map(fn ($c) => $c->value, TicketSentiment::cases());
        $validUrgencies = array_map(fn ($c) => $c->value, TicketUrgency::cases());

        if (!in_array($category, $validCategories, true)) {
            return 'invalid category: ' . (is_scalar($category) ? (string) $category : 'missing');
        }
        if (!in_array($sentiment, $validSentiments, true)) {
            return 'invalid sentiment: ' . (is_scalar($sentiment) ? (string) $sentiment : 'missing');
        }
        if (!in_array($urgency, $validUrgencies, true)) {
            return 'invalid urgency: ' . (is_scalar($urgency) ? (string) $urgency : 'missing');
        }
        if (!is_string($reply)) {
            return 'reply must be string';
        }

        return null;
    }

    private function defaultSchema(): array
    {
        return [
            'category' => TicketCategory::General->value,
            'sentiment' => TicketSentiment::Neutral->value,
            'reply' => 'We have received your request. Our team will get back to you shortly.',
            'urgency' => TicketUrgency::Medium->value,
        ];
    }
}
