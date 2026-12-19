<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportingRequest extends Model
{
    protected $fillable = [
        'no_permintaan', 'visit_id', 'doctor_id', 'type', 'examination_name',
        'clinical_notes', 'symptoms', 'entry_reason', 'status', 'result', 'result_file', 'verified_by', 'verified_at',
    ];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public static array $statusLabels = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'selesai' => 'Hasil Selesai',
        'terverifikasi' => 'Terverifikasi',
        'batal' => 'Batal',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'lab' ? 'Laboratorium' : 'Radiologi';
    }
}