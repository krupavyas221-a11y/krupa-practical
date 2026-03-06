<?php

namespace App\Events;

use App\Models\Agent;
use App\Models\Ticket;
use Illuminate\Foundation\Events\Dispatchable;

class TicketAssigned
{
    use Dispatchable;

    public function __construct(
        public readonly Ticket $ticket,
        public readonly Agent $agent,
    ) {}
}
