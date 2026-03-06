<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreateTicketRequest;
use App\Jobs\AssignTicketJob;
use App\Models\Skill;
use App\Models\Ticket;
use App\Services\TicketAssignmentService;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function __construct(private readonly TicketAssignmentService $assignmentService)
    {
    }

    public function store(CreateTicketRequest $request): JsonResponse
    {
        $skill = Skill::where('name', $request->skill_required)->firstOrFail();

        $ticket = Ticket::create([
            'title' => $request->title,
            'description' => $request->description,
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $this->assignmentService->logEvent($ticket, 'ticket_created', [
            'title' => $ticket->title,
            'skill' => $skill->name,
        ]);

        AssignTicketJob::dispatch($ticket);

        return response()->json([
            'ticket_id' => $ticket->id,
            'status' => $ticket->status,
        ], 201);
    }
}
