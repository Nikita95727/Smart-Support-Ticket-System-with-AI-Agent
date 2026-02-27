<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AiStatus;
use App\Exceptions\Ai\AiMalformedResponseException;
use App\Jobs\ProcessTicketWithAiJob;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiMalformedResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_malformed_response_job_failed_sets_ai_error(): void
    {
        $ticket = Ticket::query()->create([
            'title' => 'Test',
            'description' => 'Content',
            'status' => 'open',
            'ai_status' => AiStatus::Pending,
        ]);

        $job = new ProcessTicketWithAiJob($ticket);
        $job->failed(AiMalformedResponseException::invalidJson('garbage', 'Syntax error'));

        $ticket->refresh();
        $this->assertSame(AiStatus::Failed, $ticket->ai_status);
        $this->assertStringContainsString('invalid JSON', $ticket->ai_error ?? '');
    }
}
