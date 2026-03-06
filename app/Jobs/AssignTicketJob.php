<?php

namespace App\Jobs;

use App\Models\Ticket;
use App\Services\TicketAssignmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AssignTicketJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(public readonly Ticket $ticket)
    {
    }

    public function handle(TicketAssignmentService $service): void
    {
        $service->assign($this->ticket);
    }
}
