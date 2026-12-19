<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Visit extends Model
{
    use LogsActivity;

    protected $fillable = [
        'no_kunjungan', 'patient_id', 'polyclinic_id', 'doctor_id', 'visit_date',
        'queue_number', 'queue_prefix', 'status', 'visit_type', 'bpjs_number', 'complaint',
        'check_in_at', 'called_at', 'finished_at', 'created_by', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'check_in_at' => 'datetime',
            'called_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DIPANGGIL = 'dipanggil';

    public const STATUS_PERAWAT = 'diperiksa_perawat';

    public const STATUS_DOKTER = 'diperiksa_dokter';

    public const STATUS_BAYAR = 'menunggu_pembayaran';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_BATAL = 'batal';

    public const ACTIVE_STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIPANGGIL,
        self::STATUS_PERAWAT,
        self::STATUS_DOKTER,
        self::STATUS_BAYAR,
    ];

    public static array $statusLabels = [
        self::STATUS_MENUNGGU => 'Menunggu',
        self::STATUS_DIPANGGIL => 'Dipanggil',
        self::STATUS_PERAWAT => 'Siap Dokter',
        self::STATUS_DOKTER => 'Diperiksa Dokter',
        self::STATUS_BAYAR => 'Menunggu Bayar',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_BATAL => 'Batal',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vitalSigns(): HasMany
    {
        return $this->hasMany(VitalSign::class)->latest('recorded_at');
    }

    public function latestVitalSign(): HasOne
    {
        return $this->hasOne(VitalSign::class)->latestOfMany('recorded_at');
    }

    public function medicalRecord(): HasOne
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(VisitProcedure::class);
    }

    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class);
    }

    public function supportingRequests(): HasMany
    {
        return $this->hasMany(SupportingRequest::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class)->latest();
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('visit_date', today());
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    protected function queueCode(): Attribute
    {
        return Attribute::get(fn () => $this->queue_prefix.'-'.str_pad((string) $this->queue_number, 3, '0', STR_PAD_LEFT));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => self::$statusLabels[$this->status] ?? ucfirst($this->status));
    }

    protected function doctorName(): Attribute
    {
        return Attribute::get(fn () => $this->doctor?->user?->name ?? '-');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'doctor_id', 'polyclinic_id', 'visit_date', 'queue_number', 'notes'])
            ->logOnlyDirty()
            ->useLogName('kunjungan')
            ->setDescriptionForEvent(fn (string $event) => match ($event) {
                'created' => 'Kunjungan baru dibuat',
                'updated' => 'Data kunjungan diperbarui',
                'deleted' => 'Kunjungan dihapus',
                default => "Kunjungan {$event}",
            });
    }
}
