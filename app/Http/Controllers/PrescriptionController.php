<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrescriptionRequest;
use App\Models\Doctor;
use App\Models\Prescription;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Support\DoctorDataScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PrescriptionController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        $this->authorize('viewAny', Prescription::class);

        $q = trim((string) $request->query('q'));

        $prescriptions = $this->scopeViaVisit(Prescription::query())
            ->with(['visit.patient', 'visit.polyclinic', 'doctor.user', 'items'])
            ->withCount('items')
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('no_resep', 'like', "%{$q}%")
                    ->orWhereHas('visit.patient', fn ($patient) => $patient->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => $this->scopeViaVisit(Prescription::query())->whereDate('created_at', today())->count(),
            'menunggu' => $this->scopeViaVisit(Prescription::query())->where('status', 'menunggu')->count(),
            'diserahkan' => $this->scopeViaVisit(Prescription::query())->where('status', 'diserahkan')->whereDate('dispensed_at', today())->count(),
            'batal' => $this->scopeViaVisit(Prescription::query())->where('status', 'batal')->count(),
        ];

        return view('prescriptions.index', compact('prescriptions', 'stats', 'q'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Prescription::class);

        $doctor = auth()->user()->doctor;
        $visits = Visit::query()
            ->whereDate('visit_date', '>=', today()->subDays(7))
            ->whereIn('status', [Visit::STATUS_DOKTER, Visit::STATUS_BAYAR, Visit::STATUS_SELESAI])
            ->when($doctor, fn ($query) => $query->where('doctor_id', $doctor->id))
            ->with(['patient', 'polyclinic', 'doctor.user'])
            ->orderByDesc('visit_date')
            ->limit(60)
            ->get();

        $selectedVisit = $request->filled('visit_id')
            ? Visit::query()->with('patient')->find($request->query('visit_id'))
            : null;

        return view('prescriptions.create', compact('visits', 'selectedVisit'));
    }

    public function store(PrescriptionRequest $request, DocumentNumberService $numbers)
    {
        $this->authorize('create', Prescription::class);

        $visit = Visit::query()->with('patient')->findOrFail($request->validated('visit_id'));
        $doctor = auth()->user()->doctor;

        if ($doctor && (int) $visit->doctor_id !== (int) $doctor->id) {
            abort(403, 'Anda hanya dapat membuat resep untuk kunjungan Anda sendiri.');
        }

        if (in_array($visit->status, [Visit::STATUS_BATAL], true)) {
            return back()->withInput()->with('error', 'Kunjungan dibatalkan. Resep tidak dapat dibuat.');
        }

        $prescription = Prescription::query()->create([
            'no_resep' => $numbers->prescriptionNumber(),
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id ?? $doctor?->id,
            'status' => 'menunggu',
            'notes' => $request->validated('notes'),
        ]);

        foreach ($request->validated('items') as $item) {
            $prescription->items()->create([
                'medicine_name' => $item['medicine_name'],
                'dosage' => $item['dosage'] ?? null,
                'usage_rule' => $item['usage_rule'] ?? null,
                'quantity' => $item['quantity'],
                'unit' => $item['unit'] ?? 'tablet',
                'notes' => $item['notes'] ?? null,
            ]);
        }

        activity('resep')
            ->performedOn($prescription)
            ->causedBy($request->user())
            ->withProperties(['items' => $prescription->items()->count()])
            ->log('Membuat resep obat');

        return redirect()->route('prescriptions.show', $prescription)
            ->with('success', "Resep {$prescription->no_resep} berhasil dibuat. Cetak dan berikan kepada pasien.");
    }

    public function show(Prescription $prescription)
    {
        $this->authorize('view', $prescription);
        $this->ensureDoctorOwns($prescription);

        $prescription->load(['visit.patient', 'visit.polyclinic', 'doctor.user', 'items', 'dispenser']);

        return view('prescriptions.show', compact('prescription'));
    }

    public function updateStatus(Request $request, Prescription $prescription)
    {
        $this->authorize('dispense', $prescription);

        $data = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'diproses', 'siap', 'diserahkan', 'batal'])],
        ]);

        if ($prescription->status === 'diserahkan') {
            return back()->with('error', 'Resep yang sudah diserahkan tidak dapat diubah statusnya.');
        }

        $prescription->update([
            'status' => $data['status'],
            'dispensed_by' => $data['status'] === 'diserahkan' ? $request->user()->id : null,
            'dispensed_at' => $data['status'] === 'diserahkan' ? now() : null,
        ]);

        activity('resep')
            ->performedOn($prescription)
            ->causedBy($request->user())
            ->withProperties(['status' => $data['status']])
            ->log('Memperbarui status resep');

        return back()->with('success', "Status resep diperbarui menjadi {$prescription->status}.");
    }

    public function pdf(Prescription $prescription)
    {
        $this->authorize('view', $prescription);
        $this->ensureDoctorOwns($prescription);

        $prescription->load(['visit.patient', 'visit.polyclinic', 'doctor.user', 'items']);

        $pdf = Pdf::loadView('prescriptions.pdf', [
            'prescription' => $prescription,
            'clinic' => setting(),
        ])->setPaper('a5');

        return $pdf->download("resep-{$prescription->no_resep}.pdf");
    }
}