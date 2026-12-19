<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Patient extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'no_rm', 'nik', 'bpjs_number', 'name', 'birth_date', 'gender', 'phone', 'email',
        'address', 'city', 'blood_type', 'responsible_name', 'responsible_relation',
        'responsible_phone', 'allergies', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class)->latest('visit_date');
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class)->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest();
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class)->latest();
    }

    protected function age(): Attribute
    {
        return Attribute::get(fn () => $this->birth_date?->age);
    }

    protected function genderLabel(): Attribute
    {
        return Attribute::get(fn () => $this->gender === 'L' ? 'Laki-laki' : 'Perempuan');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('pasien')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Pasien baru terdaftar',
                'updated' => 'Data pasien diperbarui',
                'deleted' => 'Data pasien diarsipkan',
                'restored' => 'Data pasien dipulihkan',
                default => "Data pasien {$event}",
            });
    }
}
