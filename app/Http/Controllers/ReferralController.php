<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Referral;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Services\QueueService;
use App\Support\DoctorDataScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        abort_unless(auth()->user()->can('medical-records.view'), 403);

        $type = in_array($request->query('type'), ['internal', 'eksternal'], true) ? $request->query('type') : null;
        $q = trim((string) $request->query('q'));

        $referrals = $this->scopeViaVisit(Referral::query())
            ->with(['patient', 'fromPolyclinic', 'fromDoctor.user', 'targetPolyclinic', 'targetDoctor.user', 'targetVisit', 'visit'])
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('no_rujukan', 'like', "%{$q}%")
                    ->orWhere('external_facility', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'total' => $this->scopeViaVisit(Referral::query())->count(),
            'internal' => $this->scopeViaVisit(Referral::query())->where('type', 'internal')->count(),
            'eksternal' => $this->scopeViaVisit(Referral::query())->where('type', 'eksternal')->count(),
            'today' => $this->scopeViaVisit(Referral::query())->whereDate('created_at', today())->count(),
        ];

        return view('referrals.index', compact('referrals', 'stats', 'type', 'q'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->can('medical-records.update'), 403);

        $doctor = $this->scopedDoctor();
        $visits = Visit::query()
            ->whereDate('visit_date', '>=', today()->subDays(7))
            ->where('status', '!=', Visit::STATUS_BATAL)
            ->when($doctor, fn ($q) => $q->where('doctor_id', $doctor->id))
            ->with(['patient', 'polyclinic', 'medicalRecord'])
            ->orderByDesc('visit_date')
            ->limit(60)
            ->get();

        $selectedVisit = $request->filled('visit_id')
            ? Visit::query()->with(['patient', 'polyclinic', 'medicalRecord'])->find($request->query('visit_id'))
            : null;

        if ($selectedVisit) {
            $this->ensureDoctorOwns($selectedVisit);
        }

        $polyclinics = Polyclinic::query()->active()->get();
        $doctors = Doctor::query()
            ->active()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with(['user', 'polyclinic'])
            ->get();

        return view('referrals.create', compact('visits', 'selectedVisit', 'polyclinics', 'doctors'));
    }

    public function store(Request $request, DocumentNumberService $numbers, QueueService $queue)
    {
        abort_unless(auth()->user()->can('medical-records.update'), 403);

        $data = $request->validate([
            'visit_id' => ['required', 'exists:visits,id'],
            'type' => ['required', 'in:internal,eksternal'],
            'target_polyclinic_id' => ['nullable', 'required_if:type,internal', 'exists:polyclinics,id'],
            'target_doctor_id' => ['nullable', 'exists:doctors,id'],
            'external_facility' => ['nullable', 'required_if:type,eksternal', 'string', 'max:150'],
            'external_department' => ['nullable', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
            'clinical_summary' => ['nullable', 'string', 'max:2000'],
        ], [
            'target_polyclinic_id.required_if' => 'Poli tujuan wajib dipilih untuk rujukan internal.',
            'external_facility.required_if' => 'Rumah sakit / faskes tujuan wajib diisi untuk rujukan eksternal.',
            'reason.required' => 'Alasan / keterangan rujukan wajib diisi.',
        ]);

        $visit = Visit::query()->with(['patient', 'polyclinic', 'medicalRecord'])->findOrFail($data['visit_id']);
        $this->ensureDoctorOwns($visit);

        if ($visit->status === Visit::STATUS_BATAL) {
            return back()->withInput()->with('error', 'Kunjungan yang dibatalkan tidak dapat dirujuk.');
        }

        if ($data['type'] === 'internal') {
            $targetPoly = Polyclinic::query()->where('is_active', true)->findOrFail($data['target_polyclinic_id']);
            if ((int) $targetPoly->id === (int) $visit->polyclinic_id) {
                return back()->withInput()->withErrors(['target_polyclinic_id' => 'Poli tujuan harus berbeda dari poli asal.']);
            }

            $targetDoctor = null;
            if (! empty($data['target_doctor_id'])) {
                $targetDoctor = Doctor::query()->where('is_active', true)->findOrFail($data['target_doctor_id']);
                if ((int) $targetDoctor->polyclinic_id !== (int) $targetPoly->id) {
                    return back()->withInput()->withErrors(['target_doctor_id' => 'Dokter tujuan tidak bertugas di poli tersebut.']);
                }
            } else {
                $candidates = Doctor::query()
                    ->where('polyclinic_id', $targetPoly->id)
                    ->where('is_active', true)
                    ->whereHas('user', fn ($q) => $q->where('is_active', true))
                    ->get();

                foreach ($candidates as $candidate) {
                    $schedule = $queue->effectiveSchedule($candidate->id, today());
                    if ($schedule && ($schedule['available'] ?? false) && ($queue->remainingQuota($candidate->id, today()) ?? 0) > 0) {
                        $targetDoctor = $candidate;
                        break;
                    }
                }
            }

            $result = DB::transaction(function () use ($visit, $targetPoly, $targetDoctor, $data, $numbers, $queue) {
                $prefixes = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];
                $prefix = $prefixes[$targetPoly->code] ?? strtoupper(substr($targetPoly->code, 0, 1));

                $targetVisit = Visit::query()->create([
                    'no_kunjungan' => $numbers->visitNumber(today()->toDateString()),
                    'patient_id' => $visit->patient_id,
                    'polyclinic_id' => $targetPoly->id,
                    'doctor_id' => $targetDoctor?->id,
                    'visit_date' => today()->toDateString(),
                    'queue_number' => $queue->nextQueueNumber($targetPoly->id, today()),
                    'queue_prefix' => $prefix,
                    'status' => Visit::STATUS_MENUNGGU,
                    'visit_type' => $visit->visit_type,
                    'bpjs_number' => $visit->bpjs_number,
                    'complaint' => $visit->complaint,
                    'notes' => "Rujukan internal dari {$visit->polyclinic?->name}: {$data['reason']}",
                    'check_in_at' => now(),
                    'created_by' => auth()->id(),
                ]);

                $referral = Referral::query()->create([
                    'no_rujukan' => 'RJK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                    'visit_id' => $visit->id,
                    'patient_id' => $visit->patient_id,
                    'from_polyclinic_id' => $visit->polyclinic_id,
                    'from_doctor_id' => $visit->doctor_id,
                    'type' => 'internal',
                    'target_polyclinic_id' => $targetPoly->id,
                    'target_doctor_id' => $targetDoctor?->id,
                    'target_visit_id' => $targetVisit->id,
                    'reason' => $data['reason'],
                    'clinical_summary' => $data['clinical_summary'] ?? null,
                    'status' => 'aktif',
                    'created_by' => auth()->id(),
                ]);

                return ['referral' => $referral, 'targetVisit' => $targetVisit];
            });

            activity('rujukan')
                ->performedOn($result['referral'])
                ->causedBy($request->user())
                ->withProperties([
                    'type' => 'internal',
                    'to_poly' => $targetPoly->name,
                    'queue_code' => $result['targetVisit']->queue_code,
                ])
                ->log('Membuat rujukan internal antar poli');

            return redirect()
                ->route('medical-records.show', $visit)
                ->with('success', "Rujukan internal ke {$targetPoly->name} berhasil dibuat. Nomor antrean baru pasien: {$result['targetVisit']->queue_code}.");
        }

        $referral = Referral::query()->create([
            'no_rujukan' => 'RJK-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'visit_id' => $visit->id,
            'patient_id' => $visit->patient_id,
            'from_polyclinic_id' => $visit->polyclinic_id,
            'from_doctor_id' => $visit->doctor_id,
            'type' => 'eksternal',
            'external_facility' => $data['external_facility'],
            'external_department' => $data['external_department'] ?? null,
            'reason' => $data['reason'],
            'clinical_summary' => $data['clinical_summary'] ?? null,
            'status' => 'aktif',
            'created_by' => auth()->id(),
        ]);

        activity('rujukan')
            ->performedOn($referral)
            ->causedBy($request->user())
            ->withProperties([
                'type' => 'eksternal',
                'facility' => $data['external_facility'],
            ])
            ->log('Membuat rujukan eksternal ke faskes lain');

        return redirect()
            ->route('medical-records.show', $visit)
            ->with('success', "Rujukan eksternal ke {$data['external_facility']} ({$referral->no_rujukan}) berhasil dicatat.");
    }

    public function pdf(Referral $referral)
    {
        abort_unless(auth()->user()->can('medical-records.view'), 403);

        $referral->load(['visit.medicalRecord', 'visit.polyclinic', 'visit.doctor.user', 'patient', 'targetPolyclinic']);
        $visit = $referral->visit;
        $this->ensureDoctorOwns($visit);

        $destination = $referral->type === 'eksternal'
            ? trim($referral->external_facility.($referral->external_department ? ' — '.$referral->external_department : ''))
            : ($referral->targetPolyclinic?->name ?? 'Poli Tujuan');

        $pdf = Pdf::loadView('letters.referral-pdf', [
            'visit' => $visit,
            'record' => $visit->medicalRecord,
            'clinic' => setting(),
            'number' => $referral->no_rujukan,
            'destination' => $destination,
            'referral' => $referral,
        ])->setPaper('a4');

        return $pdf->stream("surat-rujukan-{$referral->no_rujukan}.pdf");
    }
}
