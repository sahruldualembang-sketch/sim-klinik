<?php

namespace App\Http\Controllers;

use App\Models\Prescription;

/**
 * Verifikasi keaslian resep (N-9): halaman publik tanpa login.
 *
 * Hanya bisa dibuka lewat URL bertanda tangan (middleware `signed` di
 * rute) yang tercetak sebagai QR di PDF resep — tanda tangan URL
 * membuktikan resep diterbitkan oleh klinik ini.
 */
class PrescriptionVerificationController extends Controller
{
    public function show(Prescription $prescription)
    {
        $prescription->load(['visit.patient', 'visit.polyclinic', 'doctor.user']);

        return view('prescriptions.verify', compact('prescription'));
    }
}
