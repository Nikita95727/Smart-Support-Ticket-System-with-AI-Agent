<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\AiTicketAnalysis;
use App\Enums\AiStatus;
use App\Jobs\ProcessTicketWithAiJob;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAiFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_failed_sets_ai_status_failed_with_defaults(): void
    {
        $ticket = Ticket::query()->create([
            'title' => 'Test',
            'description' => 'Content',
            'status' => 'open',
            'ai_status' => AiStatus::Pending,
        ]);

        $job = new ProcessTicketWithAiJob($ticket);
        $job->failed(new \RuntimeException('All AI providers failed'));

        $ticket->refresh();
        $this->assertSame(AiStatus::Failed, $ticket->ai_status);
        $this->assertSame('All AI providers failed', $ticket->ai_error);
        $this->assertNotNull($ticket->ai_processed_at);
        $this->assertSame('General', $ticket->category?->value);
        $this->assertSame('Neutral', $ticket->sentiment?->value);
    }
}
