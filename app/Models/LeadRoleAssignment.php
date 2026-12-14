<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadRoleAssignment extends Model
{
    protected $fillable = [
        'lead_id',
        'lead_role_id',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            LeadRole::class,
            'lead_role_id'
        );
    }
}
