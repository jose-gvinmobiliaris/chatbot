<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Lead extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'lead_type',
    ];

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(LeadSubmission::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            LeadRole::class,
            'lead_role_assignments'
        )->withTimestamps();
    }
}
