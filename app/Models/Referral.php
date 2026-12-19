<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = [
        'no_rujukan',
        'visit_id',
        'patient_id',
        'from_polyclinic_id',
        'from_doctor_id',
        'type',
        'target_polyclinic_id',
        'target_doctor_id',
        'target_visit_id',
        'external_facility',
        'external_department',
        'reason',
        'clinical_summary',
        'status',
        'created_by',
    ];

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function targetVisit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'target_visit_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function fromPolyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'from_polyclinic_id');
    }

    public function fromDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'from_doctor_id');
    }

    public function targetPolyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'target_polyclinic_id');
    }

    public function targetDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'target_doctor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
