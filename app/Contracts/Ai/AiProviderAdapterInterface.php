<?php

declare(strict_types=1);

namespace App\Contracts\Ai;

interface AiProviderAdapterInterface
{
    public function complete(string $systemPrompt, string $userContent): string;
}
