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
        $doctors = Doctor::query()
            ->active()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with(['user', 'polyclinic'])
            ->get();

        return view('registrations.index', compact('visits', 'stats', 'polyclinics', 'doctors', 'q'));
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
            $bpjsInput = trim((string) ($data['bpjs_number'] ?? ''));

            $patient = $data['mode'] === 'existing'
                ? Patient::query()->withTrashed()->find($data['patient_id'])
                : Patient::query()->create([
                    'no_rm' => $numbers->patientNumber(),
                    'name' => $data['name'],
                    'nik' => $data['nik'] ?? null,
                    'bpjs_number' => $bpjsInput !== '' ? $bpjsInput : null,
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

            if ($bpjsInput !== '' && $patient->bpjs_number !== $bpjsInput) {
                $patient->update(['bpjs_number' => $bpjsInput]);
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
            $visitBpjs = $bpjsInput !== '' ? $bpjsInput : ($data['visit_type'] === 'asuransi' ? $patient->bpjs_number : null);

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
                'bpjs_number' => $visitBpjs,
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

    /**
     * Petugas pendaftaran/CS menentukan atau mengubah poli & dokter
     * (misalnya untuk pasien reservasi online yang memilih "Tidak tahu").
     */
    public function assign(Request $request, Visit $visit, QueueService $queue)
    {
        $this->authorize('create', Visit::class);

        if (! in_array($visit->status, [Visit::STATUS_MENUNGGU, Visit::STATUS_DIPANGGIL], true)) {
            return back()->with('error', 'Poli dan dokter hanya dapat diubah sebelum pemeriksaan dimulai.');
        }

        $data = $request->validate([
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
        ]);

        $polyclinic = Polyclinic::query()->where('is_active', true)->findOrFail($data['polyclinic_id']);
        $doctor = Doctor::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with('user')
            ->findOrFail($data['doctor_id']);

        if ((int) $doctor->polyclinic_id !== (int) $polyclinic->id) {
            return back()->with('error', 'Dokter yang dipilih tidak bertugas di poli tersebut.');
        }

        $visitDate = $visit->visit_date ?? today();
        $schedule = $queue->effectiveSchedule($doctor->id, $visitDate);
        if (! $schedule || ! ($schedule['available'] ?? false)) {
            return back()->with('error', 'Dokter tidak memiliki jadwal praktik pada tanggal kunjungan tersebut.');
        }

        if ((int) $visit->doctor_id !== (int) $doctor->id && ($queue->remainingQuota($doctor->id, $visitDate) ?? 0) <= 0) {
            return back()->with('error', 'Kuota dokter pada tanggal tersebut sudah penuh.');
        }

        $polyChanged = (int) $visit->polyclinic_id !== (int) $polyclinic->id;

        DB::transaction(function () use ($visit, $polyclinic, $doctor, $visitDate, $polyChanged, $queue) {
            $updates = [
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor->id,
            ];

            if ($polyChanged) {
                $prefixes = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];
                $updates['queue_prefix'] = $prefixes[$polyclinic->code] ?? strtoupper(substr($polyclinic->code, 0, 1));
                $updates['queue_number'] = $queue->nextQueueNumber($polyclinic->id, $visitDate);
            }

            $visit->update($updates);
        });

        $visit->refresh()->load(['polyclinic', 'doctor.user']);

        activity('pendaftaran')
            ->performedOn($visit)
            ->causedBy($request->user())
            ->withProperties([
                'polyclinic' => $visit->polyclinic?->name,
                'doctor' => $visit->doctor?->user?->name,
                'queue_code' => $visit->queue_code,
            ])
            ->log('Petugas menetapkan poli dan dokter kunjungan');

        $message = $polyChanged
            ? "Poli & dokter diperbarui ke {$visit->polyclinic->name} ({$visit->doctor->user?->name}). Nomor antrean baru: {$visit->queue_code}."
            : "Dokter kunjungan {$visit->queue_code} diperbarui menjadi {$visit->doctor->user?->name}.";

        return back()->with('success', $message);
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
