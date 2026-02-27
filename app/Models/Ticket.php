<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiStatus;
use App\Enums\TicketCategory;
use App\Enums\TicketSentiment;
use App\Enums\TicketStatus;
use App\Enums\TicketUrgency;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $fillable = [
        'title',
        'description',
        'status',
        'category',
        'sentiment',
        'suggested_reply',
        'urgency',
        'ai_status',
        'ai_processed_at',
        'ai_error',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'category' => TicketCategory::class,
            'sentiment' => TicketSentiment::class,
            'urgency' => TicketUrgency::class,
            'ai_status' => AiStatus::class,
            'ai_processed_at' => 'datetime',
        ];
    }
}
