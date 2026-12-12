<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    use DoctorDataScope;
    public function index(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $patients = $this->scopePatientRecords(Patient::query())
            ->withCount('visits')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%")
                        ->orWhere('nik', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('gender'), fn ($query) => $query->where('gender', $request->query('gender')))
            ->when($status === 'arsip', fn ($query) => $query->onlyTrashed())
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => $this->scopePatientRecords(Patient::query())->withTrashed()->count(),
            'active' => $this->scopePatientRecords(Patient::query())->where('is_active', true)->count(),
            'new_month' => $this->scopePatientRecords(Patient::query())->where('created_at', '>=', today()->startOfMonth())->count(),
            'visited_month' => $this->scopePatientRecords(Patient::query())->whereHas('visits', fn ($query) => $query->where('visit_date', '>=', today()->startOfMonth()))->count(),
            'archived' => $this->scopePatientRecords(Patient::query())->onlyTrashed()->count(),
        ];

        return view('patients.index', compact('patients', 'stats', 'q'));
    }

    public function create()
    {
        $this->authorize('create', Patient::class);

        return view('patients.create');
    }

    public function store(PatientRequest $request, DocumentNumberService $numbers)
    {
        $this->authorize('create', Patient::class);

        $patient = Patient::query()->create($request->validated() + [
            'no_rm' => $numbers->patientNumber(),
        ]);

        return redirect()->route('patients.show', $patient)
            ->with('success', "Pasien {$patient->name} berhasil terdaftar dengan No. RM {$patient->no_rm}.");
    }

    public function show(Patient $patient)
    {
        $this->authorize('view', $patient);
        $this->ensureDoctorOwns($patient);

        $doctor = $this->scopedDoctor();

        $patient->load([
            'visits' => function ($query) use ($doctor) {
                $query->with(['polyclinic', 'doctor.user', 'invoice'])->latest('visit_date')->limit(20);
                if ($doctor) {
                    $query->where('doctor_id', $doctor->id);
                }
            },
        ]);

        $user = auth()->user();

        $records = $user?->can('medical-records.view')
            ? $patient->medicalRecords()
                ->when($doctor, fn ($query) => $query->where('doctor_id', $doctor->id))
                ->with(['visit.polyclinic', 'doctor.user'])->limit(10)->get()
            : collect();

        $invoices = $user?->can('invoices.view')
            ? $patient->invoices()
                ->when($doctor, fn ($query) => $query->whereHas('visit', fn ($sub) => $sub->where('doctor_id', $doctor->id)))
                ->with('visit')->limit(10)->get()
            : collect();

        return view('patients.show', compact('patient', 'records', 'invoices'));
    }

    public function edit(Patient $patient)
    {
        $this->authorize('update', $patient);
        $this->ensureDoctorOwns($patient);

        return view('patients.edit', compact('patient'));
    }

    public function update(PatientRequest $request, Patient $patient)
    {
        $this->authorize('update', $patient);
        $this->ensureDoctorOwns($patient);

        $patient->update($request->validated());

        return redirect()->route('patients.show', $patient)->with('success', 'Data pasien berhasil diperbarui.');
    }

    public function destroy(Patient $patient)
    {
        $this->authorize('delete', $patient);
        $this->ensureDoctorOwns($patient);

        $hasActiveVisit = Visit::query()->where('patient_id', $patient->id)->active()->exists();
        if ($hasActiveVisit) {
            return back()->with('error', 'Pasien masih memiliki kunjungan aktif dan tidak dapat dinonaktifkan.');
        }

        $patient->update(['is_active' => false]);
        $patient->delete();

        return redirect()->route('patients.index')->with('success', 'Data pasien berhasil diarsipkan (soft delete).');
    }

    public function restore(Patient $patient)
    {
        $this->authorize('delete', $patient);
        $this->ensureDoctorOwns($patient);

        $patient->restore();
        $patient->update(['is_active' => true]);

        return redirect()->route('patients.show', $patient)
            ->with('success', "Data pasien {$patient->name} berhasil dipulihkan.");
    }

    public function search(Request $request)
    {
        $this->authorize('viewAny', Patient::class);

        $q = trim((string) $request->query('q'));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $patients = $this->scopePatientRecords(Patient::query())
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('no_rm', 'like', "%{$q}%")
                    ->orWhere('nik', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(8)
            ->get();

        return response()->json($patients->map(fn (Patient $patient) => [
            'id' => $patient->id,
            'no_rm' => $patient->no_rm,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'birth_date' => $patient->birth_date?->format('d/m/Y'),
            'age' => $patient->age,
            'phone' => $patient->phone,
            'allergies' => $patient->allergies,
        ]));
    }
}
