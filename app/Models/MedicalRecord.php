<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MedicalRecord extends Model
{
    use LogsActivity;

    protected $fillable = [
        'visit_id', 'patient_id', 'doctor_id', 'subjective', 'objective', 'assessment',
        'plan', 'diagnosis', 'icd10_code', 'physical_exam', 'disease_history',
        'notes', 'follow_up_date', 'status', 'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'follow_up_date' => 'date',
            'finalized_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(MedicalRecordRevision::class)->latest();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'subjective', 'objective', 'assessment', 'plan', 'diagnosis',
                'icd10_code', 'physical_exam', 'disease_history', 'notes', 'follow_up_date', 'status',
            ])
            ->logOnlyDirty()
            ->useLogName('rekam-medis')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Rekam medis dibuat',
                'updated' => 'Rekam medis diperbarui',
                default => "Rekam medis {$event}",
            });
    }
}
