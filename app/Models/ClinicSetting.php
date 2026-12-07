<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicSetting extends Model
{
    protected $fillable = [
        'name', 'tagline', 'logo_path', 'address', 'phone', 'email', 'website',
        'sip_number', 'operational_hours', 'rm_prefix', 'invoice_prefix',
        'prescription_prefix', 'queue_prefix', 'timezone', 'currency',
        'announce_template', 'announce_test_text', 'announce_doctor',
        'announce_sound_enabled', 'announce_test_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'operational_hours' => 'array',
            'announce_doctor' => 'boolean',
            'announce_sound_enabled' => 'boolean',
            'announce_test_sent_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->first();
    }
}