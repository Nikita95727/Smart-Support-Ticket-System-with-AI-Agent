<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\TicketResource;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService,
    ) {
    }

    public function index(): AnonymousResourceCollection
    {
        return TicketResource::collection($this->ticketService->getAll());
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->ticketService->create(
            $request->validated('title'),
            $request->validated('description'),
        );

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(201);
    }

    public function show(int $id): TicketResource
    {
        $ticket = $this->ticketService->getByIdOrFail($id);

        return new TicketResource($ticket);
    }
}
