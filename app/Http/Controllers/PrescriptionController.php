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
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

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

        if ($selectedVisit) {
            $this->ensureDoctorOwns($selectedVisit);
        }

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

        // Peringatan alergi server-side (N-2): tolak bila ada nama obat yang
        // cocok dengan alergi pasien. Pencocokan kata utuh (word boundary),
        // case-insensitive; kata alergi di bawah 4 huruf dan "Tidak ada" diabaikan.
        if ($allergy = $this->findAllergyMatch($visit->patient?->allergies, $request->validated('items'))) {
            return back()->withInput()->withErrors([
                "items.{$allergy['index']}.medicine_name" => "Obat \"{$allergy['medicine']}\" mengandung alergi pasien: {$allergy['allergy']}. Ganti obat atau konsultasikan dengan dokter penanggung jawab.",
            ]);
        }

        $isRepeatable = $request->boolean('is_repeatable');

        $prescription = Prescription::query()->create([
            'no_resep' => $numbers->prescriptionNumber(),
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id ?? $doctor?->id,
            'status' => 'menunggu',
            'notes' => $request->validated('notes'),
            'is_repeatable' => $isRepeatable,
            'repeat_count' => $isRepeatable ? $request->validated('repeat_count') : null,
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
        $user = $request->user();
        abort_unless($user->can('prescriptions.dispense') || $user->can('prescriptions.create'), 403);
        $this->ensureDoctorOwns($prescription);

        $allowedStatuses = $user->can('prescriptions.dispense')
            ? ['menunggu', 'diproses', 'siap', 'diserahkan', 'batal']
            : ['diserahkan', 'batal'];

        $data = $request->validate([
            'status' => ['required', Rule::in($allowedStatuses)],
        ]);

        if (in_array($prescription->status, ['diserahkan', 'batal'], true)) {
            return back()->with('error', 'Resep yang sudah final tidak dapat diubah statusnya.');
        }

        $prescription->update([
            'status' => $data['status'],
            'dispensed_by' => $data['status'] === 'diserahkan' ? $user->id : null,
            'dispensed_at' => $data['status'] === 'diserahkan' ? now() : null,
        ]);

        activity('resep')
            ->performedOn($prescription)
            ->causedBy($user)
            ->withProperties(['status' => $data['status']])
            ->log('Memperbarui status resep');

        return back()->with('success', "Status resep diperbarui menjadi {$prescription->status}.");
    }

    public function pdf(Prescription $prescription)
    {
        $this->authorize('view', $prescription);
        $this->ensureDoctorOwns($prescription);

        $prescription->load(['visit.patient', 'visit.polyclinic', 'doctor.user', 'items']);

        // QR verifikasi resep (N-9): URL bertanda tangan menuju halaman
        // verifikasi publik; dicetak sebagai QR di PDF.
        $verifyUrl = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);
        $qrFormat = extension_loaded('imagick') ? 'png' : 'svg';
        $qrMime = $qrFormat === 'png' ? 'image/png' : 'image/svg+xml';
        $qrCode = base64_encode((string) QrCode::format($qrFormat)->size(120)->generate($verifyUrl));

        $pdf = Pdf::loadView('prescriptions.pdf', [
            'prescription' => $prescription,
            'clinic' => setting(),
            'verifyUrl' => $verifyUrl,
            'qrCode' => $qrCode,
            'qrMime' => $qrMime,
        ])->setPaper('a5');

        return $pdf->download("resep-{$prescription->no_resep}.pdf");
    }

    /**
     * Cari item obat yang cocok dengan salah satu kata alergi pasien.
     *
     * Aturan: alergi dipisah koma; kata alergi minimal 4 huruf; entri
     * "Tidak ada" diabaikan; pencocokan kata utuh (word boundary) dan
     * case-insensitive — "Amoxicillin" tidak cocok dengan alergi
     * "Penisilin", tapi "Penisilin 500 mg" cocok.
     *
     * @return array{index: int, medicine: string, allergy: string}|null
     */
    protected function findAllergyMatch(?string $allergies, array $items): ?array
    {
        $words = $this->allergyWords($allergies);

        if ($words === []) {
            return null;
        }

        foreach ($items as $index => $item) {
            $medicine = (string) ($item['medicine_name'] ?? '');

            foreach ($words as $word) {
                if (preg_match('/\b'.preg_quote($word, '/').'\b/iu', $medicine)) {
                    return ['index' => $index, 'medicine' => $medicine, 'allergy' => $word];
                }
            }
        }

        return null;
    }

    /** Pecah teks alergi bebas menjadi daftar kata alergi yang dipakai untuk pencocokan. */
    protected function allergyWords(?string $allergies): array
    {
        if ($allergies === null || trim($allergies) === '') {
            return [];
        }

        $words = [];

        foreach (explode(',', $allergies) as $part) {
            $word = trim($part);

            if ($word === '' || mb_strlen($word) < 4) {
                continue;
            }

            if (str_contains(mb_strtolower($word), 'tidak ada')) {
                continue;
            }

            $words[] = $word;
        }

        return $words;
    }
}