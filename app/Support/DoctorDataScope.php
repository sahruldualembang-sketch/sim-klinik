<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pembatasan data untuk akun berperan Dokter.
 *
 * Dokter hanya boleh melihat/mengubah data pasien yang pernah memilih dia
 * sebagai dokter. Peran lain tidak terpengaruh.
 */
trait DoctorDataScope
{
    protected function doctorRestricted(): bool
    {
        return (bool) auth()->user()?->hasRole('dokter');
    }

    protected function scopedDoctor(): ?Doctor
    {
        if (! $this->doctorRestricted()) {
            return null;
        }

        return auth()->user()->doctor;
    }

    /** Pasien yang memiliki minimal satu kunjungan dengan dokter ini. */
    protected function scopePatientRecords(Builder $query): Builder
    {
        if (! $this->doctorRestricted()) {
            return $query;
        }

        $doctor = $this->scopedDoctor();

        if (! $doctor) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('visits', fn ($sub) => $sub->where('doctor_id', $doctor->id));
    }

    /** Kunjungan yang ditangani dokter ini. */
    protected function scopeVisitRecords(Builder $query): Builder
    {
        if (! $this->doctorRestricted()) {
            return $query;
        }

        $doctor = $this->scopedDoctor();

        if (! $doctor) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('doctor_id', $doctor->id);
    }

    /** Record yang memiliki relasi visit milik dokter ini (RME, resep, penunjang, dll). */
    protected function scopeViaVisit(Builder $query): Builder
    {
        if (! $this->doctorRestricted()) {
            return $query;
        }

        $doctor = $this->scopedDoctor();

        if (! $doctor) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('visit', fn ($sub) => $sub->where('doctor_id', $doctor->id));
    }

    /** Batalkan akses bila model bukan milik dokter yang sedang login. */
    protected function ensureDoctorOwns($model): void
    {
        if (! $this->doctorRestricted()) {
            return;
        }

        $doctor = $this->scopedDoctor();

        abort_unless($doctor, 403, 'Profil dokter belum terdaftar.');

        if ($model instanceof Patient) {
            $allowed = $model->visits()->where('doctor_id', $doctor->id)->exists();
        } elseif ($model instanceof Visit) {
            $allowed = (int) $model->doctor_id === (int) $doctor->id;
        } else {
            $visit = $model->visit ?? null;
            $allowed = $visit && (int) $visit->doctor_id === (int) $doctor->id;
        }

        abort_unless($allowed, 403, 'Anda hanya dapat mengakses data pasien yang memilih Anda sebagai dokter.');
    }
}