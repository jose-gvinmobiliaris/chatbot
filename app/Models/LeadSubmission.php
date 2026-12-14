<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadSubmission extends Model
{
    protected $fillable = [
        'lead_id',
        'source',
        'form_id',
        'intent',
        'project_code',
        'property_type',
        'answers',
        'privacy_policy',
        'terms_and_conditions',
        'accepted_at',
        'landing_page',
        'utm',
        'external_id',
        'dbhub_lead_id',
        'sync_status',
        'sync_attempts',
        'synced_at',
        'last_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'utm' => 'array',
            'privacy_policy' => 'boolean',
            'terms_and_conditions' => 'boolean',
            'accepted_at' => 'datetime',
            'synced_at' => 'datetime',
            'sync_attempts' => 'integer',
        ];
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
