<?php

namespace Tests\Unit;

use App\Jobs\AssignTicketJob;
use App\Models\Agent;
use App\Models\Skill;
use App\Models\Ticket;
use App\Services\TicketAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TicketAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private TicketAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TicketAssignmentService();
    }

    #[Test]
    public function ticket_is_assigned_to_eligible_active_agent_with_required_skill(): void
    {
        $skill = Skill::create(['name' => 'Billing']);
        $agent = Agent::create([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'max_capacity' => 5,
            'is_active' => true,
        ]);
        $agent->skills()->attach($skill->id);

        $ticket = Ticket::create([
            'title' => 'Billing issue',
            'description' => 'Need help',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertTrue($result);

        $ticket->refresh();
        $this->assertEquals('assigned', $ticket->status);
        $this->assertEquals($agent->id, $ticket->agent_id);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'ticket_assigned',
        ]);
    }

    #[Test]
    public function agent_capacity_is_respected_and_not_exceeded(): void
    {
        $skill = Skill::create(['name' => 'Technical']);
        $agent = Agent::create([
            'name' => 'Bob',
            'email' => 'bob@example.com',
            'max_capacity' => 2,
            'is_active' => true,
        ]);
        $agent->skills()->attach($skill->id);

        Ticket::create(['title' => 'T1', 'skill_id' => $skill->id, 'agent_id' => $agent->id, 'status' => 'assigned']);
        Ticket::create(['title' => 'T2', 'skill_id' => $skill->id, 'agent_id' => $agent->id, 'status' => 'assigned']);

        $ticket = Ticket::create([
            'title' => 'T3 - should not be assigned',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertFalse($result);

        $ticket->refresh();
        $this->assertEquals('open', $ticket->status);
        $this->assertNull($ticket->agent_id);
    }

    #[Test]
    public function assignment_fails_when_no_agent_is_available(): void
    {
        $skill = Skill::create(['name' => 'Sales']);

        $ticket = Ticket::create([
            'title' => 'Sales inquiry',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertFalse($result);

        $ticket->refresh();
        $this->assertEquals('open', $ticket->status);
        $this->assertNull($ticket->agent_id);

        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'assignment_failed',
        ]);
    }

    #[Test]
    public function ticket_is_not_assigned_to_inactive_agent(): void
    {
        $skill = Skill::create(['name' => 'Refund']);
        $agent = Agent::create([
            'name' => 'Carol',
            'email' => 'carol@example.com',
            'max_capacity' => 10,
            'is_active' => false,
        ]);
        $agent->skills()->attach($skill->id);

        $ticket = Ticket::create([
            'title' => 'Refund request',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertFalse($result);
        $ticket->refresh();
        $this->assertNull($ticket->agent_id);
    }

    #[Test]
    public function ticket_is_assigned_to_least_loaded_agent(): void
    {
        $skill = Skill::create(['name' => 'Support']);

        $agentA = Agent::create(['name' => 'AgentA', 'email' => 'a@example.com', 'max_capacity' => 10, 'is_active' => true]);
        $agentB = Agent::create(['name' => 'AgentB', 'email' => 'b@example.com', 'max_capacity' => 5, 'is_active' => true]);

        $agentA->skills()->attach($skill->id);
        $agentB->skills()->attach($skill->id);

        Ticket::create(['title' => 'A1', 'skill_id' => $skill->id, 'agent_id' => $agentA->id, 'status' => 'assigned']);
        Ticket::create(['title' => 'A2', 'skill_id' => $skill->id, 'agent_id' => $agentA->id, 'status' => 'assigned']);

        $ticket = Ticket::create([
            'title' => 'New ticket',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertTrue($result);
        $ticket->refresh();
        $this->assertEquals($agentB->id, $ticket->agent_id);
    }

    #[Test]
    public function assignment_fails_when_agent_lacks_required_skill(): void
    {
        $billing = Skill::create(['name' => 'Billing2']);
        $technical = Skill::create(['name' => 'Technical2']);

        $agent = Agent::create(['name' => 'Dave', 'email' => 'dave@example.com', 'max_capacity' => 10, 'is_active' => true]);
        $agent->skills()->attach($technical->id); // Has Technical, not Billing

        $ticket = Ticket::create([
            'title' => 'Billing problem',
            'skill_id' => $billing->id,
            'status' => 'open',
        ]);

        $result = $this->service->assign($ticket);

        $this->assertFalse($result);
        $ticket->refresh();
        $this->assertNull($ticket->agent_id);
    }

    #[Test]
    public function assign_ticket_job_dispatches_and_assigns(): void
    {
        $skill = Skill::create(['name' => 'JobSkill']);
        $agent = Agent::create(['name' => 'Eve', 'email' => 'eve@example.com', 'max_capacity' => 5, 'is_active' => true]);
        $agent->skills()->attach($skill->id);

        $ticket = Ticket::create([
            'title' => 'Job test ticket',
            'skill_id' => $skill->id,
            'status' => 'open',
        ]);

        $job = new AssignTicketJob($ticket);
        $job->handle($this->service);

        $ticket->refresh();
        $this->assertEquals('assigned', $ticket->status);
        $this->assertEquals($agent->id, $ticket->agent_id);
    }
}
