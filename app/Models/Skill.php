<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Skill extends Model
{
    protected $fillable = ['name'];

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'agent_skills');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
