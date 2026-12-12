<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use App\Support\DoctorDataScope;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Surat rujukan & surat keterangan (N-5): cetakan PDF dari kunjungan/RME.
 *
 * Nomor surat: SRJ-YYYYMMDD-XXXX untuk rujukan dan SKT-YYYYMMDD-XXXX
 * untuk keterangan, XXXX = id kunjungan (4 digit, nol di depan).
 */
class LetterController extends Controller
{
    use DoctorDataScope;

    public function referral(Visit $visit)
    {
        $this->ensureDoctorOwns($visit);

        if ($visit->status === Visit::STATUS_BATAL || ! $visit->medicalRecord) {
            abort(422, 'Surat rujukan hanya dapat diterbitkan untuk kunjungan aktif yang memiliki rekam medis.');
        }

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'medicalRecord']);

        $number = 'SRJ-'.now()->format('Ymd').'-'.str_pad((string) $visit->id, 4, '0', STR_PAD_LEFT);
        $destination = trim((string) request()->query('tujuan', ''));
        $destination = $destination !== '' ? mb_substr($destination, 0, 150) : 'Rumah Sakit Rujukan';

        activity('surat')
            ->performedOn($visit)
            ->causedBy(auth()->user())
            ->withProperties(['number' => $number, 'type' => 'rujukan', 'destination' => $destination])
            ->log('Menerbitkan surat rujukan');

        $pdf = Pdf::loadView('letters.referral-pdf', [
            'visit' => $visit,
            'record' => $visit->medicalRecord,
            'clinic' => setting(),
            'number' => $number,
            'destination' => $destination,
        ])->setPaper('a4');

        return $pdf->download("surat-rujukan-{$number}.pdf");
    }

    public function certificate(Visit $visit)
    {
        $this->ensureDoctorOwns($visit);

        if ($visit->status === Visit::STATUS_BATAL || ! $visit->medicalRecord) {
            abort(422, 'Surat keterangan hanya dapat diterbitkan untuk kunjungan aktif yang memiliki rekam medis.');
        }

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'medicalRecord']);

        $type = request()->query('jenis', 'sakit') === 'sehat' ? 'sehat' : 'sakit';
        $restDays = (int) request()->query('lama_istirahat', 3);
        $restDays = max(1, min($restDays, 14));

        $number = 'SKT-'.now()->format('Ymd').'-'.str_pad((string) $visit->id, 4, '0', STR_PAD_LEFT);

        activity('surat')
            ->performedOn($visit)
            ->causedBy(auth()->user())
            ->withProperties(['number' => $number, 'type' => $type, 'rest_days' => $type === 'sakit' ? $restDays : null])
            ->log("Menerbitkan surat keterangan {$type}");

        $pdf = Pdf::loadView('letters.certificate-pdf', [
            'visit' => $visit,
            'record' => $visit->medicalRecord,
            'clinic' => setting(),
            'number' => $number,
            'type' => $type,
            'restDays' => $restDays,
        ])->setPaper('a4');

        return $pdf->download("surat-keterangan-{$number}.pdf");
    }
}
