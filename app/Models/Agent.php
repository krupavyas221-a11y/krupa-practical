<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class Agent extends Model
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'max_capacity', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'max_capacity' => 'integer',
    ];

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'agent_skills');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function openTickets(): HasMany
    {
        return $this->hasMany(Ticket::class)->whereIn('status', ['open', 'assigned']);
    }

    public function currentOpenTicketsCount(): int
    {
        return $this->openTickets()->count();
    }

    public function hasCapacity(): bool
    {
        return $this->currentOpenTicketsCount() < $this->max_capacity;
    }

    public function loadPercentage(): float
    {
        if ($this->max_capacity === 0) {
            return 100.0;
        }

        return ($this->currentOpenTicketsCount() / $this->max_capacity) * 100;
    }
}
