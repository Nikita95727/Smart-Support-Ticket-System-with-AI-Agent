<?php

declare(strict_types=1);

namespace App\Exceptions\Ai;

use RuntimeException;

class AiMalformedResponseException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $rawPayload = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function invalidJson(string $raw, ?string $jsonError = null): self
    {
        $msg = 'Malformed AI response: invalid JSON';
        if ($jsonError !== null) {
            $msg .= " ({$jsonError})";
        }
        return new self($msg, $raw);
    }

    public static function invalidSchema(string $raw, string $reason): self
    {
        return new self("Malformed AI response: {$reason}", $raw);
    }
}
