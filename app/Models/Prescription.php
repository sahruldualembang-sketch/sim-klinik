<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Prescription extends Model
{
    use LogsActivity;

    protected $fillable = [
        'no_resep', 'visit_id', 'doctor_id', 'status', 'notes', 'is_repeatable',
        'repeat_count', 'dispensed_by', 'dispensed_at',
    ];

    protected function casts(): array
    {
        return ['dispensed_at' => 'datetime', 'is_repeatable' => 'boolean'];
    }

    public static array $statusLabels = [
        // Label tampilan saja; nilai status di database tidak berubah.
        // Klinik tanpa apotek internal: resep dibuat dokter lalu dicetak
        // dan diberikan ke pasien untuk ditebus di apotek luar.
        'menunggu' => 'Baru Dibuat',
        'diproses' => 'Diproses',
        'siap' => 'Siap Dicetak',
        'diserahkan' => 'Diberikan ke Pasien',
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

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function dispenser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'notes'])
            ->logOnlyDirty()
            ->useLogName('resep')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Resep dibuat',
                'updated' => 'Status resep diperbarui',
                default => "Resep {$event}",
            });
    }
}