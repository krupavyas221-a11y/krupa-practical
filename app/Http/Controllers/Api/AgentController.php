<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use Illuminate\Http\JsonResponse;

class AgentController extends Controller
{
    public function workload(int $id): JsonResponse
    {
        $agent = Agent::findOrFail($id);

        $openTickets = $agent->openTickets()->count();
        $loadPercentage = $agent->max_capacity > 0
            ? round(($openTickets / $agent->max_capacity) * 100, 2)
            : 100.0;

        return response()->json([
            'agent_id' => $agent->id,
            'max_capacity' => $agent->max_capacity,
            'open_tickets' => $openTickets,
            'load_percentage' => $loadPercentage,
        ]);
    }
}
