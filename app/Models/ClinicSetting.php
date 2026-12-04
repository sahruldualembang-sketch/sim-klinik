<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicSetting extends Model
{
    protected $fillable = [
        'name', 'tagline', 'logo_path', 'address', 'phone', 'email', 'website',
        'sip_number', 'operational_hours', 'rm_prefix', 'invoice_prefix',
        'prescription_prefix', 'queue_prefix', 'timezone', 'currency',
    ];

    protected function casts(): array
    {
        return [
            'operational_hours' => 'array',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->first();
    }
}