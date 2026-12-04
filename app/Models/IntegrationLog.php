<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationLog extends Model
{
    protected $fillable = [
        'integration_config_id', 'direction', 'endpoint', 'method', 'request_payload',
        'response_payload', 'status_code', 'status', 'retry_count', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'request_payload' => 'array',
            'response_payload' => 'array',
        ];
    }

    public function config(): BelongsTo
    {
        return $this->belongsTo(IntegrationConfig::class, 'integration_config_id');
    }
}