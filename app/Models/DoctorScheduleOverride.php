<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DoctorScheduleOverride extends Model
{
    use LogsActivity;

    protected $fillable = [
        'doctor_id', 'date', 'is_available', 'start_time', 'end_time', 'quota', 'reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_available' => 'boolean',
            'quota' => 'integer',
        ];
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('jadwal')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Penyesuaian jadwal ditambahkan',
                'updated' => 'Penyesuaian jadwal diperbarui',
                'deleted' => 'Penyesuaian jadwal dihapus',
                default => "Penyesuaian jadwal {$event}",
            });
    }
}
