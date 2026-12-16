<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrationRequest;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Services\QueueService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Visit::class);

        $q = trim((string) $request->query('q'));

        $visits = Visit::query()
            ->whereDate('visit_date', today())
            ->with(['patient', 'polyclinic', 'doctor.user', 'invoice'])
            ->when($request->filled('polyclinic_id'), fn ($query) => $query->where('polyclinic_id', $request->query('polyclinic_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($q !== '', fn ($query) => $query->whereHas('patient', fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $todayVisits = Visit::query()->whereDate('visit_date', today())->get();
        $stats = [
            'total' => $todayVisits->count(),
            'menunggu' => $todayVisits->where('status', 'menunggu')->count(),
            'aktif' => $todayVisits->whereIn('status', Visit::ACTIVE_STATUSES)->count(),
            'selesai' => $todayVisits->where('status', 'selesai')->count(),
        ];

        $polyclinics = Polyclinic::query()->active()->get();

        return view('registrations.index', compact('visits', 'stats', 'polyclinics', 'q'));
    }

    public function create(Request $request, QueueService $queue)
    {
        $this->authorize('create', Visit::class);

        $polyclinics = Polyclinic::query()->active()->get();
        $doctors = Doctor::query()->active()->with(['user', 'polyclinic'])->get();

        $doctorMeta = $doctors->mapWithKeys(function (Doctor $doctor) use ($queue) {
            $schedule = $queue->effectiveSchedule($doctor->id, today());

            return [$doctor->id => [
                'polyclinic_id' => $doctor->polyclinic_id,
                'name' => $doctor->user?->name,
                'specialization' => $doctor->specialization,
                'available' => (bool) ($schedule['available'] ?? false),
                'start_time' => $schedule['start_time'] ?? null,
                'end_time' => $schedule['end_time'] ?? null,
                'quota' => $schedule['quota'] ?? 0,
                'booked' => $queue->bookedCount($doctor->id, today()),
                'remaining' => $queue->remainingQuota($doctor->id, today()),
                'reason' => $schedule['reason'] ?? null,
            ]];
        });

        $patientId = old('patient_id', $request->query('patient_id'));
        $selectedPatient = $patientId ? Patient::query()->withTrashed()->find($patientId) : null;
        $archivedPatientNotice = null;

        if ($selectedPatient && ($selectedPatient->trashed() || ! $selectedPatient->is_active)) {
            $archivedPatientNotice = "Pasien {$selectedPatient->name} berstatus arsip/nonaktif. Pulihkan data pasien terlebih dahulu sebelum mendaftarkan kunjungan baru.";
            $selectedPatient = null;
        }

        return view('registrations.create', compact('polyclinics', 'doctors', 'doctorMeta', 'selectedPatient', 'archivedPatientNotice'));
    }

    public function store(RegistrationRequest $request, DocumentNumberService $numbers, QueueService $queue)
    {
        $this->authorize('create', Visit::class);

        $data = $request->validated();
        $polyclinic = Polyclinic::query()->where('is_active', true)->findOrFail($data['polyclinic_id']);
        $doctor = Doctor::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with('user')
            ->findOrFail($data['doctor_id']);

        if ((int) $doctor->polyclinic_id !== (int) $polyclinic->id) {
            return back()->withInput()->withErrors(['doctor_id' => 'Dokter yang dipilih tidak bertugas di poli tersebut.']);
        }

        $schedule = $queue->effectiveSchedule($doctor->id, today());
        if (! $schedule || ! $schedule['available']) {
            return back()->withInput()->withErrors(['doctor_id' => 'Dokter tidak memiliki jadwal praktik pada hari ini.']);
        }

        if ($queue->remainingQuota($doctor->id, today()) !== null && $queue->remainingQuota($doctor->id, today()) <= 0) {
            return back()->withInput()->withErrors(['doctor_id' => 'Kuota dokter pada sesi hari ini sudah penuh.']);
        }

        $visit = DB::transaction(function () use ($data, $polyclinic, $doctor, $numbers, $queue) {
            $patient = $data['mode'] === 'existing'
                ? Patient::query()->withTrashed()->find($data['patient_id'])
                : Patient::query()->create([
                    'no_rm' => $numbers->patientNumber(),
                    'name' => $data['name'],
                    'nik' => $data['nik'] ?? null,
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'allergies' => $data['allergies'] ?? null,
                    'is_active' => true,
                ]);

            if (! $patient) {
                throw ValidationException::withMessages(['patient_id' => 'Pasien tidak ditemukan.']);
            }

            if ($patient->trashed() || ! $patient->is_active) {
                throw ValidationException::withMessages([
                    'patient_id' => 'Pasien tidak aktif atau telah diarsipkan. Pulihkan data pasien terlebih dahulu.',
                ]);
            }

            if (($queue->remainingQuota($doctor->id, today()) ?? 0) <= 0) {
                throw ValidationException::withMessages(['doctor_id' => 'Kuota dokter baru saja terisi penuh.']);
            }

            $prefixes = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];
            $prefix = $prefixes[$polyclinic->code] ?? strtoupper(substr($polyclinic->code, 0, 1));

            return Visit::query()->create([
                'no_kunjungan' => $numbers->visitNumber(),
                'patient_id' => $patient->id,
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor->id,
                'visit_date' => today()->toDateString(),
                'queue_number' => $queue->nextQueueNumber($polyclinic->id),
                'queue_prefix' => $prefix,
                'status' => Visit::STATUS_MENUNGGU,
                'visit_type' => $data['visit_type'],
                'complaint' => $data['complaint'] ?? null,
                'check_in_at' => now(),
                'created_by' => auth()->id(),
            ]);
        });

        activity('pendaftaran')
            ->performedOn($visit)
            ->causedBy(auth()->user())
            ->withProperties(['queue' => $visit->queue_code, 'polyclinic' => $polyclinic->name])
            ->log('Pendaftaran kunjungan baru');

        return redirect()->route('registrations.index')
            ->with('success', "Pendaftaran berhasil. {$visit->patient->name} mendapat nomor antrean {$visit->queue_code} ({$polyclinic->name}).");
    }

    public function ticket(Visit $visit)
    {
        $this->authorize('view', $visit);

        if ($visit->status === Visit::STATUS_BATAL) {
            return back()->with('error', 'Kunjungan yang dibatalkan tidak dapat dicetak karcisnya.');
        }

        $visit->load(['patient', 'polyclinic', 'doctor.user']);

        $pdf = Pdf::loadView('registrations.ticket-pdf', [
            'visit' => $visit,
            'clinic' => setting(),
            'patientName' => $visit->patient?->name ?? '-',
            'isPortal' => false,
        ])->setPaper('a6');

        return $pdf->download("karcis-{$visit->queue_code}.pdf");
    }
}
