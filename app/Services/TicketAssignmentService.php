<?php

namespace App\Services;

use App\Events\TicketAssigned;
use App\Models\Agent;
use App\Models\Ticket;
use App\Models\TicketLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TicketAssignmentService
{
    public function assign(Ticket $ticket): bool
    {
        return DB::transaction(function () use ($ticket) {
            $ticket = Ticket::lockForUpdate()->findOrFail($ticket->id);

            if ($ticket->status === 'assigned') {
                return true;
            }

            $agent = $this->findBestAgent($ticket);

            if ($agent === null) {
                $this->logEvent($ticket, 'assignment_failed', [
                    'reason' => 'No eligible agent available',
                    'skill_id' => $ticket->skill_id,
                ]);

                Log::warning('Ticket assignment failed: no eligible agent', [
                    'ticket_id' => $ticket->id,
                    'skill_id' => $ticket->skill_id,
                ]);

                return false;
            }

            $agent = Agent::lockForUpdate()->findOrFail($agent->id);

            $currentCount = $agent->openTickets()->count();
            if ($currentCount >= $agent->max_capacity) {
                $this->logEvent($ticket, 'assignment_failed', [
                    'reason' => 'Agent capacity exceeded after lock',
                    'agent_id' => $agent->id,
                ]);
                return false;
            }

            $ticket->agent_id = $agent->id;
            $ticket->status = 'assigned';
            $ticket->save();

            $this->logEvent($ticket, 'ticket_assigned', [
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
            ]);

            Cache::forget($this->workloadCacheKey($ticket->skill_id));

            TicketAssigned::dispatch($ticket, $agent);

            return true;
        });
    }

    private function findBestAgent(Ticket $ticket): ?Agent
    {
        $cacheKey = $this->workloadCacheKey($ticket->skill_id);

        return Cache::remember($cacheKey, 60, function () use ($ticket) {
            return Agent::query()
                ->where('is_active', true)
                ->when($ticket->skill_id, function ($query) use ($ticket) {
                    $query->whereHas('skills', fn ($q) => $q->where('skills.id', $ticket->skill_id));
                })
                ->withCount(['tickets as open_count' => fn ($q) => $q->whereIn('status', ['open', 'assigned'])])
                ->get()
                ->filter(fn (Agent $agent) => $agent->open_count < $agent->max_capacity)
                ->sortBy(fn (Agent $agent) => $agent->open_count / $agent->max_capacity)
                ->first();
        });
    }

    private function workloadCacheKey(?int $skillId): string
    {
        return 'agent_workload_skill_' . ($skillId ?? 'any');
    }

    public function logEvent(Ticket $ticket, string $action, array $metadata = []): void
    {
        TicketLog::create([
            'ticket_id' => $ticket->id,
            'action' => $action,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
