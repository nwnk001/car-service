<?php
declare(strict_types=1);

namespace App\Domain;

enum OrderStatus: string
{
    case Pending    = 'pending';
    case Accepted   = 'accepted';
    case EnRoute    = 'en_route';
    case Arrived    = 'arrived';
    case InProgress = 'in_progress';
    case Completed  = 'completed';
    case Paid       = 'paid';
    case Settled    = 'settled';
    case Cancelled  = 'cancelled';
}