<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status?->value,
            'category' => $this->category?->value,
            'sentiment' => $this->sentiment?->value,
            'suggested_reply' => $this->suggested_reply,
            'urgency' => $this->urgency?->value,
            'ai_status' => $this->ai_status?->value,
            'ai_processed_at' => $this->ai_processed_at?->toIso8601String(),
            'ai_error' => $this->ai_error,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
