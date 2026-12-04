<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class DoctorSchedule extends Model
{
    use LogsActivity;

    protected $fillable = [
        'doctor_id', 'polyclinic_id', 'day_of_week', 'start_time', 'end_time', 'quota', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'quota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public static array $days = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function getDayNameAttribute(): string
    {
        return static::$days[$this->day_of_week] ?? '-';
    }

    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5).' – '.substr((string) $this->end_time, 0, 5);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->useLogName('jadwal')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Jadwal praktik ditambahkan',
                'updated' => 'Jadwal praktik diperbarui',
                'deleted' => 'Jadwal praktik dihapus',
                default => "Jadwal praktik {$event}",
            });
    }
}
