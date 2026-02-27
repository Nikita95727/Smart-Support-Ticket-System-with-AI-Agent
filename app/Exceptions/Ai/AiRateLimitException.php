<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

class AiRateLimitException extends AiProviderException
{
    public readonly ?int $retryAfterSeconds;

    public function __construct(
        string $provider,
        ?int $retryAfterSeconds = null,
        ?\Throwable $previous = null,
    ) {
        $this->retryAfterSeconds = $retryAfterSeconds;

        $message = "Rate limit exceeded for provider [{$provider}]";
        if ($retryAfterSeconds !== null) {
            $message .= ", retry after {$retryAfterSeconds}s";
        }

        parent::__construct($message, $provider, 429, $previous);
    }
}
