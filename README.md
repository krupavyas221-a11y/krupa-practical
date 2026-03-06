# Support Ticket Assignment System

A Laravel 12 API for managing support tickets with automatic agent assignment, skill-based routing, and load balancing.

---

## Requirements

- PHP 8.3+
- Composer 2.x
- MySQL 8.0+ (or MariaDB 10.6+)

---

## Setup Instructions

### 1. Clone the Repository

```bash
git clone <repo-url>
cd krupa-practical
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and set your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=krupa_practical
DB_USERNAME=root
DB_PASSWORD=your_password

QUEUE_CONNECTION=database
```

### 4. Create the Database

```sql
CREATE DATABASE krupa_practical CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 5. Run Migrations

```bash
php artisan migrate
```

This creates the following tables:
- `agents` — agent profiles
- `skills` — available skills (Billing, Technical, Sales, Refund, etc.)
- `agent_skills` — pivot table linking agents to skills
- `tickets` — support tickets
- `ticket_logs` — audit log of all assignment events
- `jobs` — Laravel queue jobs table

### 6. Seed Sample Data (Optional)

To quickly test the API, insert sample data via Tinker:

```bash
php artisan tinker
```

```php
$billing = App\Models\Skill::create(['name' => 'Billing']);
$tech    = App\Models\Skill::create(['name' => 'Technical']);

$agent = App\Models\Agent::create([
    'name'         => 'Alice Smith',
    'email'        => 'alice@example.com',
    'max_capacity' => 10,
    'is_active'    => true,
]);
$agent->skills()->attach([$billing->id, $tech->id]);
```

---

## API Endpoints

### Create Ticket

```
POST /api/tickets
Content-Type: application/json
```

**Request Body:**

```json
{
  "title": "Cannot access my account",
  "description": "Getting a login error since yesterday.",
  "skill_required": "Technical"
}
```

**Response (201 Created):**

```json
{
  "ticket_id": 1,
  "status": "open"
}
```

> The ticket is queued for assignment immediately after creation. Assignment is processed asynchronously by the queue worker.

---

### Get Agent Workload

```
GET /api/agents/{id}/workload
```

**Response (200 OK):**

```json
{
  "agent_id": 1,
  "max_capacity": 10,
  "open_tickets": 3,
  "load_percentage": 30.0
}
```

---

## How to Run the Queue Worker

Ticket assignment is processed via a Laravel queue job. Start the worker with:

```bash
php artisan queue:work --queue=default --tries=3
```

For production, use `--daemon` mode or a process manager like Supervisor:

```bash
php artisan queue:work --daemon --sleep=3 --tries=3
```

---

## How to Run Tests

```bash
php artisan test tests/Unit/TicketAssignmentServiceTest.php
```

Or run all tests:

```bash
php artisan test
```

The test suite covers:
- Successful ticket assignment to eligible agent with matching skill
- Agent capacity enforcement (cannot exceed `max_capacity`)
- Assignment failure when no agent is available (logged as `assignment_failed`)
- Inactive agents are excluded from assignment
- Least-loaded agent is chosen (load balancing)
- Agents without required skill are excluded
- Queue job correctly triggers assignment

---

## Bonus Features

### Caching for Agent Workload

`TicketAssignmentService::findBestAgent()` caches the result of the agent workload query per skill using `Cache::remember()` with a 60-second TTL. The cache key is `agent_workload_skill_{skillId}` (or `agent_workload_skill_any` for tickets without a required skill).

The cache is invalidated immediately after a successful ticket assignment so subsequent assignments use fresh data. Correctness is still guaranteed by the `lockForUpdate()` + capacity re-check inside the DB transaction.

### Event When Ticket Assigned

`App\Events\TicketAssigned` is dispatched after every successful assignment. It carries the `$ticket` and `$agent` instances. Registered in `AppServiceProvider::boot()`.

### Notification to Agent

`App\Listeners\SendTicketAssignedNotification` listens for `TicketAssigned` and calls `$agent->notify(new TicketAssignedNotification($ticket))`.

The `TicketAssignedNotification` uses the `mail` channel. Configure mail credentials in `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="Support System"
```

---

## System Design

### Assignment Rules

| Rule | Description |
|------|-------------|
| Active only | Only `is_active = true` agents are eligible |
| Skill match | Agent must have the ticket's required skill |
| Capacity check | `open_tickets < max_capacity` |
| Load balancing | Assign to agent with lowest `open_tickets / max_capacity` ratio |
| No agent found | Ticket stays `open`, event logged as `assignment_failed` |

### Flow

```
POST /api/tickets
  -> Create ticket (status: open)
  -> Log: ticket_created
  -> Dispatch AssignTicketJob to queue
  -> Return 201 response immediately

Queue Worker picks up AssignTicketJob
  -> DB transaction with row-level locking
  -> Find least-loaded eligible agent (from cache, TTL 60s)
  -> Update ticket (status: assigned, agent_id)
  -> Log: ticket_assigned (or assignment_failed)
  -> Invalidate agent workload cache
  -> Fire TicketAssigned event
     -> SendTicketAssignedNotification listener
        -> Email notification sent to agent
```

### Concurrency Handling

- Each assignment runs inside a `DB::transaction()`
- Ticket row is locked with `lockForUpdate()` to prevent duplicate processing
- Agent capacity is re-verified after acquiring the lock to handle race conditions

### Indexing

Key indexes for performance at scale (100k tickets/day, 500 agents):
- `agents.is_active`
- `tickets.status`
- `tickets.agent_id`
- `tickets.skill_id`
- `ticket_logs.ticket_id`, `ticket_logs.action`

---

## Project Structure

```
app/
├── Events/
│   └── TicketAssigned.php            # Fired after successful ticket assignment
├── Listeners/
│   └── SendTicketAssignedNotification.php  # Sends email notification to agent
├── Notifications/
│   └── TicketAssignedNotification.php      # Mail notification for assigned agent
├── Http/
│   ├── Controllers/Api/
│   │   ├── AgentController.php       # GET /api/agents/{id}/workload
│   │   └── TicketController.php      # POST /api/tickets
│   └── Requests/
│       └── CreateTicketRequest.php   # Form request validation
├── Jobs/
│   └── AssignTicketJob.php           # Queue job for async assignment
├── Models/
│   ├── Agent.php                     # Notifiable trait added
│   ├── Skill.php
│   ├── Ticket.php
│   └── TicketLog.php
└── Services/
    └── TicketAssignmentService.php   # Core assignment logic (with cache + event)

database/migrations/
├── ..._create_agents_table.php
├── ..._create_skills_table.php
├── ..._create_agent_skills_table.php
├── ..._create_tickets_table.php
└── ..._create_ticket_logs_table.php

routes/
└── api.php

tests/Unit/
└── TicketAssignmentServiceTest.php
```
