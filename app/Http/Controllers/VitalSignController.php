<?php

namespace App\Http\Controllers;

use App\Http\Requests\VitalSignRequest;
use App\Models\Visit;
use App\Models\VitalSign;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

class VitalSignController extends Controller
{
    use DoctorDataScope;

    public function create(Visit $visit)
    {
        $this->authorize('create', \App\Models\VitalSign::class);
        $this->ensureDoctorOwns($visit);

        if (in_array($visit->status, [Visit::STATUS_BAYAR, Visit::STATUS_SELESAI, Visit::STATUS_BATAL], true)) {
            return back()->with('error', 'Kunjungan sudah ditutup. Tanda vital tidak dapat ditambahkan.');
        }

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'latestVitalSign']);
        $vital = $visit->latestVitalSign;

        return view('vitals.create', compact('visit', 'vital'));
    }

    public function store(VitalSignRequest $request, Visit $visit)
    {
        $this->authorize('create', VitalSign::class);
        $this->ensureDoctorOwns($visit);

        if (in_array($visit->status, [Visit::STATUS_BAYAR, Visit::STATUS_SELESAI, Visit::STATUS_BATAL], true)) {
            return back()->with('error', 'Kunjungan sudah ditutup. Tanda vital tidak dapat ditambahkan.');
        }

        $data = $request->validated();
        $bmi = null;

        if (! empty($data['weight']) && ! empty($data['height'])) {
            $bmi = round($data['weight'] / (($data['height'] / 100) ** 2), 1);
        }

        $vital = VitalSign::query()->create($data + [
            'visit_id' => $visit->id,
            'nurse_id' => $request->user()->id,
            'bmi' => $bmi,
            'recorded_at' => now(),
        ]);

        if (in_array($visit->status, [Visit::STATUS_MENUNGGU, Visit::STATUS_DIPANGGIL], true)) {
            $visit->update(['status' => Visit::STATUS_PERAWAT]);
        }

        activity('pemeriksaan')
            ->performedOn($vital)
            ->causedBy($request->user())
            ->withProperties(['visit' => $visit->no_kunjungan, 'bmi' => $bmi])
            ->log('Mencatat tanda vital pasien');

        $targetRoute = $request->user()->can('queues.view')
            ? route('queues.index')
            : route('medical-records.show', $visit);

        return redirect($targetRoute)
            ->with('success', 'Tanda vital berhasil dicatat. Pasien siap menunggu konsultasi dokter.');
    }
}