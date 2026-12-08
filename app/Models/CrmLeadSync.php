<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmLeadSync extends Model
{
    protected $table = 'crm_lead_syncs';

    protected $fillable = [
        'conversation_id',
        'wordpress_project_id',
        'external_id',
        'dbhub_lead_id',
        'status',
        'attempts',
        'synced_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'wordpress_project_id' => 'integer',
            'dbhub_lead_id' => 'integer',
            'attempts' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}