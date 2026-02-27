<?php

declare(strict_types=1);

namespace App\Jobs;

use App\DTOs\AiTicketAnalysis;
use App\Models\Ticket;
use App\Repositories\TicketRepository;
use App\Services\Ai\AiTicketAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessTicketWithAiJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    /** @var array<int, int> */
    public array $backoff;

    public function __construct(
        public Ticket $ticket,
    ) {
        $this->onQueue('default');
        $this->tries = (int) config('ai.queue_tries', 3);
        $this->backoff = config('ai.queue_backoff', [60, 120, 300]);
    }

    public function handle(AiTicketAnalyzer $analyzer, TicketRepository $repository): void
    {
        $analysis = $analyzer->analyze($this->ticket->description, ['ticket_id' => $this->ticket->id]);
        $repository->updateAiAnalysis($this->ticket, $analysis);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('AI processing failed after all retries, applying defaults', [
            'ticket_id' => $this->ticket->id,
            'error' => $e->getMessage(),
        ]);

        app(TicketRepository::class)->markAiFailed(
            $this->ticket,
            AiTicketAnalysis::defaults(),
            $e->getMessage(),
        );
    }
}
