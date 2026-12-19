<?php

namespace App\Http\Controllers;

use App\Http\Requests\SupportingRequestRequest;
use App\Models\SupportingRequest;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SupportingRequestController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        $this->authorize('viewAny', SupportingRequest::class);

        $type = in_array($request->query('type'), ['lab', 'radiologi'], true) ? $request->query('type') : 'lab';
        $q = trim((string) $request->query('q'));

        $requests = $this->scopeViaVisit(SupportingRequest::query())
            ->where('type', $type)
            ->with(['visit.patient', 'doctor.user', 'verifier'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('no_permintaan', 'like', "%{$q}%")
                    ->orWhere('examination_name', 'like', "%{$q}%")
                    ->orWhereHas('visit.patient', fn ($patient) => $patient->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'lab_pending' => $this->scopeViaVisit(SupportingRequest::query())->where('type', 'lab')->whereIn('status', ['menunggu', 'diproses'])->count(),
            'rad_pending' => $this->scopeViaVisit(SupportingRequest::query())->where('type', 'radiologi')->whereIn('status', ['menunggu', 'diproses'])->count(),
            'verified_today' => $this->scopeViaVisit(SupportingRequest::query())->where('status', 'terverifikasi')->whereDate('verified_at', today())->count(),
            'total_today' => $this->scopeViaVisit(SupportingRequest::query())->whereDate('created_at', today())->count(),
        ];

        return view('supporting.index', compact('requests', 'stats', 'type', 'q'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', SupportingRequest::class);

        $doctor = auth()->user()->doctor;
        $visits = Visit::query()
            ->whereDate('visit_date', '>=', today()->subDays(7))
            ->whereIn('status', [
                Visit::STATUS_MENUNGGU,
                Visit::STATUS_DIPANGGIL,
                Visit::STATUS_PERAWAT,
                Visit::STATUS_DOKTER,
                Visit::STATUS_BAYAR,
            ])
            ->when($doctor, fn ($query) => $query->where('doctor_id', $doctor->id))
            ->with(['patient', 'polyclinic'])
            ->orderByDesc('visit_date')
            ->limit(60)
            ->get();

        $selectedVisit = $request->filled('visit_id') ? Visit::query()->with('patient')->find($request->query('visit_id')) : null;

        if ($selectedVisit) {
            $this->ensureDoctorOwns($selectedVisit);
        }

        $visitBiodata = $visits->mapWithKeys(fn (Visit $v) => [$v->id => [
            'name' => $v->patient?->name ?? '-',
            'no_rm' => $v->patient?->no_rm ?? '-',
            'age' => $v->patient?->age ?? '-',
            'gender' => $v->patient?->gender_label ?? '-',
            'phone' => $v->patient?->phone ?: '—',
            'birth_date' => $v->patient?->birth_date?->format('d/m/Y') ?? '-',
            'address' => $v->patient?->address ?: '—',
            'allergies' => $v->patient?->allergies ?: 'Tidak ada',
            'complaint' => $v->complaint ?: '',
        ]]);

        return view('supporting.create', compact('visits', 'selectedVisit', 'visitBiodata', 'request'));
    }

    public function store(SupportingRequestRequest $request, DocumentNumberService $numbers)
    {
        $this->authorize('create', SupportingRequest::class);

        $data = $request->validated();
        $visit = Visit::query()->with('patient')->findOrFail($data['visit_id']);

        if (in_array($visit->status, [Visit::STATUS_BATAL, Visit::STATUS_SELESAI], true)) {
            return back()->with('error', 'Kunjungan sudah selesai atau dibatalkan. Permintaan penunjang tidak dapat dibuat.');
        }

        $doctor = auth()->user()->doctor;

        if ($doctor && (int) $visit->doctor_id !== (int) $doctor->id) {
            abort(403, 'Anda hanya dapat membuat permintaan untuk kunjungan Anda sendiri.');
        }

        $supporting = SupportingRequest::query()->create([
            'no_permintaan' => $numbers->supportingNumber($data['type']),
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id ?? $doctor?->id,
            'type' => $data['type'],
            'examination_name' => $data['examination_name'],
            'symptoms' => $data['symptoms'] ?? null,
            'entry_reason' => $data['entry_reason'] ?? null,
            'clinical_notes' => $data['clinical_notes'] ?? null,
            'status' => 'menunggu',
        ]);

        activity('penunjang')
            ->performedOn($supporting)
            ->causedBy($request->user())
            ->withProperties(['type' => $supporting->type, 'examination' => $supporting->examination_name])
            ->log('Membuat permintaan pemeriksaan penunjang');

        return redirect()->route('supporting.show', $supporting)
            ->with('success', "Permintaan {$supporting->no_permintaan} berhasil dibuat.");
    }

    public function show(SupportingRequest $supporting)
    {
        $this->authorize('view', $supporting);
        $this->ensureDoctorOwns($supporting);

        $supporting->load(['visit.patient', 'visit.polyclinic', 'doctor.user', 'verifier']);

        return view('supporting.show', compact('supporting'));
    }

    /**
     * Lampiran hasil pemeriksaan bersifat data medis: simpan di disk privat dan
     * alirkan hanya melalui route yang sudah melewati otorisasi.
     */
    public function attachment(SupportingRequest $supporting)
    {
        $this->authorize('view', $supporting);
        $this->ensureDoctorOwns($supporting);

        abort_unless(
            $supporting->result_file && Storage::disk('local')->exists($supporting->result_file),
            404,
            'Lampiran hasil tidak ditemukan.'
        );

        return Storage::disk('local')->response($supporting->result_file, basename($supporting->result_file), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request, SupportingRequest $supporting)
    {
        $this->authorize('verify', $supporting);

        if ($supporting->status === 'terverifikasi') {
            return back()->with('error', 'Permintaan penunjang yang sudah terverifikasi tidak dapat diubah.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'diproses', 'selesai', 'terverifikasi', 'batal'])],
            'result' => ['nullable', 'string', 'max:5000'],
            'result_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        if ($request->hasFile('result_file')) {
            $data['result_file'] = $request->file('result_file')->store('results', 'local');
        } else {
            unset($data['result_file']);
        }

        if ($data['status'] === 'terverifikasi' && empty($data['result'])) {
            return back()->withInput()->withErrors(['result' => 'Hasil pemeriksaan wajib diisi sebelum verifikasi.']);
        }

        $data['verified_by'] = $data['status'] === 'terverifikasi' ? $request->user()->id : null;
        $data['verified_at'] = $data['status'] === 'terverifikasi' ? now() : null;

        $supporting->update($data);

        activity('penunjang')
            ->performedOn($supporting)
            ->causedBy($request->user())
            ->withProperties(['status' => $data['status']])
            ->log('Memperbarui hasil pemeriksaan penunjang');

        return back()->with('success', "Status permintaan diperbarui menjadi {$supporting->status}.");
    }
}
