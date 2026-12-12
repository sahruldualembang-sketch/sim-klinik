<?php

namespace App\Services;

use App\Models\ClinicSetting;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\SupportingRequest;
use App\Models\Visit;
use Illuminate\Support\Str;

class DocumentNumberService
{
    protected function prefix(string $key, string $fallback): string
    {
        $setting = ClinicSetting::query()->first();

        return $setting?->{$key} ?: $fallback;
    }

    public function patientNumber(): string
    {
        $next = ((int) Patient::withTrashed()->lockForUpdate()->max('id')) + 1;
        $prefix = $this->prefix('rm_prefix', 'RM');

        do {
            $candidate = $prefix.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $exists = Patient::withTrashed()->where('no_rm', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    public function visitNumber(?string $date = null): string
    {
        $date = $date ?: today()->toDateString();
        $base = 'KUN-'.str_replace('-', '', $date).'-';
        $last = Visit::query()->where('no_kunjungan', 'like', $base.'%')->lockForUpdate()->count();

        do {
            $last++;
            $candidate = $base.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while (Visit::query()->where('no_kunjungan', $candidate)->exists());

        return $candidate;
    }

    public function queueNumber(int $polyclinicId, ?string $date = null): int
    {
        $date = $date ?: today()->toDateString();

        return ((int) Visit::query()
            ->whereDate('visit_date', $date)
            ->where('polyclinic_id', $polyclinicId)
            ->lockForUpdate()
            ->max('queue_number')) + 1;
    }

    public function invoiceNumber(?string $date = null): string
    {
        $date = $date ?: today()->toDateString();
        $prefix = $this->prefix('invoice_prefix', 'INV');
        $base = $prefix.'-'.str_replace('-', '', $date).'-';
        $last = Invoice::query()->where('no_invoice', 'like', $base.'%')->lockForUpdate()->count();

        do {
            $last++;
            $candidate = $base.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while (Invoice::query()->where('no_invoice', $candidate)->exists());

        return $candidate;
    }

    public function prescriptionNumber(?string $date = null): string
    {
        $date = $date ?: today()->toDateString();
        $prefix = $this->prefix('prescription_prefix', 'RSP');
        $base = $prefix.'-'.str_replace('-', '', $date).'-';
        $last = Prescription::query()->where('no_resep', 'like', $base.'%')->lockForUpdate()->count();

        do {
            $last++;
            $candidate = $base.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while (Prescription::query()->where('no_resep', $candidate)->exists());

        return $candidate;
    }

    public function supportingNumber(string $type, ?string $date = null): string
    {
        $date = $date ?: today()->toDateString();
        $prefix = $type === 'lab' ? 'LAB' : 'RAD';
        $base = $prefix.'-'.str_replace('-', '', $date).'-';
        $last = SupportingRequest::query()->where('no_permintaan', 'like', $base.'%')->lockForUpdate()->count();

        do {
            $last++;
            $candidate = $base.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while (SupportingRequest::query()->where('no_permintaan', $candidate)->exists());

        return $candidate;
    }

    public function paymentNumber(?string $date = null): string
    {
        $date = $date ?: today()->toDateString();
        $base = 'PAY-'.str_replace('-', '', $date).'-';
        $last = Payment::query()->where('no_payment', 'like', $base.'%')->lockForUpdate()->count();

        do {
            $last++;
            $candidate = $base.str_pad((string) $last, 4, '0', STR_PAD_LEFT);
        } while (Payment::query()->where('no_payment', $candidate)->exists());

        return $candidate;
    }

    public function slug(string $value): string
    {
        return Str::slug($value);
    }
}