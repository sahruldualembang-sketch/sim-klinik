<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VitalSign extends Model
{
    protected $fillable = [
        'visit_id', 'nurse_id', 'systolic', 'diastolic', 'temperature', 'pulse',
        'respiration', 'weight', 'height', 'bmi', 'chief_complaint', 'nursing_notes', 'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'weight' => 'decimal:1',
            'height' => 'decimal:1',
            'bmi' => 'decimal:1',
            'recorded_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function nurse(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }

    public function getBloodPressureAttribute(): string
    {
        if (! $this->systolic || ! $this->diastolic) {
            return '-';
        }

        return $this->systolic.'/'.$this->diastolic;
    }
}