<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\AiTicketAnalysis;
use App\Enums\AiStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

class TicketRepository
{
    public function create(array $data): Ticket
    {
        return Ticket::query()->create($data);
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getAll(): Collection
    {
        return Ticket::query()->orderByDesc('created_at')->get();
    }

    public function findById(int $id): ?Ticket
    {
        return Ticket::query()->find($id);
    }

    public function findOrFail(int $id): Ticket
    {
        return Ticket::query()->findOrFail($id);
    }

    public function updateAiAnalysis(Ticket $ticket, AiTicketAnalysis $analysis): void
    {
        $ticket->update([
            'category' => $analysis->category->value,
            'sentiment' => $analysis->sentiment->value,
            'suggested_reply' => $analysis->reply,
            'urgency' => $analysis->urgency->value,
            'ai_status' => AiStatus::Done,
            'ai_processed_at' => now(),
            'ai_error' => null,
        ]);
    }

    public function markAiFailed(Ticket $ticket, AiTicketAnalysis $defaults, string $error): void
    {
        $ticket->update([
            'category' => $defaults->category->value,
            'sentiment' => $defaults->sentiment->value,
            'suggested_reply' => $defaults->reply,
            'urgency' => $defaults->urgency->value,
            'ai_status' => AiStatus::Failed,
            'ai_processed_at' => now(),
            'ai_error' => $error,
        ]);
    }
}
