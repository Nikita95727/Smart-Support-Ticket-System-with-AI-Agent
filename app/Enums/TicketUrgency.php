<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketUrgency: string
{
    case Low = 'Low';
    case Medium = 'Medium';
    case High = 'High';
    case Critical = 'Critical';
}
