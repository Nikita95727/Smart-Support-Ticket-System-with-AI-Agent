<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AiStatus;
use App\Enums\TicketStatus;
use App\Jobs\ProcessTicketWithAiJob;
use App\Models\Ticket;
use App\Repositories\TicketRepository;
use Illuminate\Database\Eloquent\Collection;

class TicketService
{
    public function __construct(
        private readonly TicketRepository $repository,
    ) {
    }

    public function create(string $title, string $description): Ticket
    {
        $ticket = $this->repository->create([
            'title' => $title,
            'description' => $description,
            'status' => TicketStatus::Open,
            'ai_status' => AiStatus::Pending,
        ]);

        ProcessTicketWithAiJob::dispatch($ticket);

        return $ticket;
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function getAll(): Collection
    {
        return $this->repository->getAll();
    }

    public function getById(int $id): ?Ticket
    {
        return $this->repository->findById($id);
    }

    public function getByIdOrFail(int $id): Ticket
    {
        return $this->repository->findOrFail($id);
    }
}
