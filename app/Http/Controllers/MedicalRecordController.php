<?php

namespace App\Http\Controllers;

use App\Http\Requests\MedicalRecordRequest;
use App\Models\MedicalRecord;
use App\Models\Visit;
use App\Services\MedicalRecordService;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

class MedicalRecordController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        $this->authorize('viewAny', MedicalRecord::class);

        $q = trim((string) $request->query('q'));

        $visits = $this->scopeVisitRecords(Visit::query())
            ->whereDate('visit_date', '>=', today()->subDays(30))
            ->with(['patient', 'polyclinic', 'doctor.user', 'medicalRecord', 'latestVitalSign'])
            ->withCount(['procedures', 'prescriptions', 'supportingRequests'])
            ->when($q !== '', fn ($query) => $query->whereHas('patient', fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")))
            ->when($request->filled('polyclinic_id'), fn ($query) => $query->where('polyclinic_id', $request->query('polyclinic_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('visit_date')
            ->orderBy('queue_number')
            ->paginate(14)
            ->withQueryString();

        $stats = [
            'today' => $this->scopeVisitRecords(Visit::query())->whereDate('visit_date', today())->count(),
            'with_record' => $this->scopeVisitRecords(Visit::query())->whereDate('visit_date', today())->whereHas('medicalRecord')->count(),
            'final' => $this->scopeViaVisit(MedicalRecord::query())->where('status', 'final')->whereDate('created_at', today())->count(),
            'follow_up' => $this->scopeViaVisit(MedicalRecord::query())->whereDate('follow_up_date', '>=', today())->count(),
        ];

        $polyclinics = \App\Models\Polyclinic::query()->active()
            ->when($this->scopedDoctor(), fn ($query, $doctor) => $query->whereKey($doctor->polyclinic_id))
            ->get();

        return view('medical-records.index', compact('visits', 'stats', 'q', 'polyclinics'));
    }

    public function show(Visit $visit)
    {
        $this->authorize('viewAny', MedicalRecord::class);
        $this->ensureDoctorOwns($visit);

        $visit->load([
            'patient',
            'polyclinic',
            'doctor.user',
            'latestVitalSign',
            'medicalRecord.revisions.user',
            'procedures.service',
            'prescriptions.items',
            'supportingRequests',
            'invoice',
        ]);

        $record = $visit->medicalRecord;

        $accessLog = activity('akses-rekam-medis');
        if ($record) {
            $accessLog->performedOn($record);
        }
        $accessLog
            ->causedBy(auth()->user())
            ->withProperties(['visit' => $visit->no_kunjungan, 'patient' => $visit->patient?->no_rm])
            ->log('Melihat rekam medis pasien');

        return view('medical-records.show', compact('visit', 'record'));
    }

    public function edit(Visit $visit)
    {
        $record = $visit->medicalRecord;

        if ($record) {
            $this->authorize('update', $record);
        } else {
            $this->authorize('create', MedicalRecord::class);
        }

        $this->ensureDoctorOwns($visit);

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'latestVitalSign', 'medicalRecord.revisions.user']);
        $record = $visit->medicalRecord;

        return view('medical-records.edit', compact('visit', 'record'));
    }

    public function update(MedicalRecordRequest $request, Visit $visit, MedicalRecordService $service)
    {
        if ($visit->medicalRecord) {
            $this->authorize('update', $visit->medicalRecord);
        } else {
            $this->authorize('create', MedicalRecord::class);
        }

        $this->ensureDoctorOwns($visit);

        if (in_array($visit->status, [Visit::STATUS_BATAL], true)) {
            return back()->with('error', 'Kunjungan dibatalkan. Rekam medis tidak dapat diisi.');
        }

        $record = $service->save($visit->fresh(), $request->validated(), $request->user(), $request->input('reason'));

        activity('rekam-medis')
            ->performedOn($record)
            ->causedBy($request->user())
            ->withProperties(['status' => $record->status, 'visit' => $visit->no_kunjungan])
            ->log('Menyimpan rekam medis pasien');

        return redirect()->route('medical-records.show', $visit)
            ->with('success', $record->status === 'final' ? 'Rekam medis disimpan sebagai final.' : 'Draft rekam medis berhasil disimpan.');
    }
}