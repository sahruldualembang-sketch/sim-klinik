<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IntegrationConfig extends Model
{
    protected $fillable = [
        'name', 'type', 'base_url', 'api_key', 'is_active', 'settings',
        'last_tested_at', 'last_test_status',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'settings' => 'array',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public static array $types = [
        'apotek' => 'Apotek',
        'lab' => 'Laboratorium',
        'radiologi' => 'Radiologi',
        'payment' => 'Payment Gateway',
        'asuransi' => 'Asuransi / BPJS',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(IntegrationLog::class)->latest();
    }
}