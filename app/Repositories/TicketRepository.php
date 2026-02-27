<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTOs\AiTicketAnalysis;
use App\Models\Ticket;

class TicketRepository
{
    public function create(array $data): Ticket
    {
        return Ticket::query()->create($data);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Ticket>
     */
    public function getAll(): \Illuminate\Database\Eloquent\Collection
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
        ]);
    }
}
