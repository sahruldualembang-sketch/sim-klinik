<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Services\QueueService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function create(Request $request)
    {
        $reservation = $request->session()->get('portal_reservation');
        if ($reservation && ! empty($reservation['visit_id'])) {
            $activeVisit = Visit::query()
                ->whereKey($reservation['visit_id'])
                ->whereDate('visit_date', '>=', today())
                ->whereIn('status', Visit::ACTIVE_STATUSES)
                ->exists();

            if (! $activeVisit) {
                $request->session()->forget('portal_reservation');
            }
        }

        $polyclinics = Polyclinic::query()->active()->get();
        $doctors = Doctor::query()->active()->whereHas('user', fn ($q) => $q->where('is_active', true))->with(['user', 'polyclinic'])->get();

        return view('portal.create', compact('polyclinics', 'doctors'));
    }

    /**
     * Ketersediaan + sisa kuota dokter pada satu tanggal (JSON, publik).
     */
    public function schedule(Request $request, QueueService $queue)
    {
        $validated = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'date' => ['required', 'date'],
        ]);

        $doctor = Doctor::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->findOrFail((int) $validated['doctor_id']);

        $date = Carbon::parse($validated['date'])->startOfDay();
        $schedule = $queue->effectiveSchedule($doctor->id, $date);
        $remaining = $queue->remainingQuota($doctor->id, $date);
        $available = (bool) ($schedule['available'] ?? false);

        return response()->json([
            'available' => $available,
            'start_time' => $schedule['start_time'] ?? null,
            'end_time' => $schedule['end_time'] ?? null,
            'quota' => $schedule['quota'] ?? 0,
            'booked' => $queue->bookedCount($doctor->id, $date),
            'remaining' => $remaining,
            'reason' => $available ? null : 'Dokter tidak praktik pada tanggal ini.',
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers, QueueService $queue)
    {
        $data = $request->validate([
            'polyclinic_id' => ['required', function ($attribute, $value, $fail) {
                if (! in_array($value, ['belum_tahu', 'tidak_tahu'], true) && ! Polyclinic::query()->whereKey($value)->where('is_active', true)->exists()) {
                    $fail('Poli yang dipilih tidak valid.');
                }
            }],
            'doctor_id' => ['required', function ($attribute, $value, $fail) {
                if (! in_array($value, ['belum_tahu', 'tidak_tahu'], true) && ! Doctor::query()->whereKey($value)->where('is_active', true)->exists()) {
                    $fail('Dokter yang dipilih tidak valid.');
                }
            }],
            'visit_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(14)->toDateString()],
            'is_bpjs' => ['nullable', 'in:0,1'],
            'bpjs_number' => ['nullable', 'required_if:is_bpjs,1', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'complaint' => ['required', 'string', 'max:1000'],
        ], [
            'visit_date.after_or_equal' => 'Tanggal kunjungan tidak boleh di masa lalu.',
            'visit_date.before_or_equal' => 'Reservasi hanya dapat dibuat maksimal 14 hari ke depan.',
            'bpjs_number.required_if' => 'Nomor BPJS wajib diisi jika Anda terdaftar BPJS.',
            'name.required' => 'Nama lengkap pasien wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'complaint.required' => 'Keluhan wajib diisi.',
        ]);

        $polyUnknown = in_array($data['polyclinic_id'], ['belum_tahu', 'tidak_tahu'], true);
        $polyclinic = $polyUnknown
            ? (Polyclinic::query()->where('is_active', true)->where('code', 'UMU')->first()
                ?? Polyclinic::query()->where('is_active', true)->orderBy('sort_order')->firstOrFail())
            : Polyclinic::query()->where('is_active', true)->findOrFail($data['polyclinic_id']);

        $date = Carbon::parse($data['visit_date'])->startOfDay();
        $doctorUnknown = in_array($data['doctor_id'], ['belum_tahu', 'tidak_tahu'], true);
        $doctor = null;

        if ($doctorUnknown) {
            $candidates = Doctor::query()
                ->where('polyclinic_id', $polyclinic->id)
                ->where('is_active', true)
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->with('user')
                ->get();

            foreach ($candidates as $candidate) {
                $schedule = $queue->effectiveSchedule($candidate->id, $date);
                if ($schedule && ($schedule['available'] ?? false) && ($queue->remainingQuota($candidate->id, $date) ?? 0) > 0) {
                    $doctor = $candidate;
                    break;
                }
            }
        } else {
            $doctor = Doctor::query()
                ->where('is_active', true)
                ->whereHas('user', fn ($q) => $q->where('is_active', true))
                ->with('user')
                ->findOrFail($data['doctor_id']);

            if ((int) $doctor->polyclinic_id !== (int) $polyclinic->id) {
                return back()->withInput()->withErrors(['doctor_id' => 'Dokter yang dipilih tidak bertugas di poli tersebut.']);
            }

            $schedule = $queue->effectiveSchedule($doctor->id, $date);
            if (! $schedule || ! $schedule['available']) {
                return back()->withInput()->withErrors(['doctor_id' => 'Dokter tidak memiliki jadwal praktik pada tanggal tersebut.']);
            }

            if (($queue->remainingQuota($doctor->id, $date) ?? 0) <= 0) {
                return back()->withInput()->withErrors(['doctor_id' => 'Kuota dokter pada tanggal tersebut sudah penuh.']);
            }
        }

        $isBpjs = ($data['is_bpjs'] ?? '0') === '1';
        $bpjsNumber = $isBpjs ? trim((string) ($data['bpjs_number'] ?? '')) : null;
        $notesParts = [];
        if ($polyUnknown) {
            $notesParts[] = "Poli dipilih pasien: Belum tahu (diarahkan ke {$polyclinic->name}).";
        }
        if ($doctorUnknown) {
            $notesParts[] = 'Dokter dipilih pasien: Belum tahu.';
        }

        $visit = DB::transaction(function () use ($data, $polyclinic, $doctor, $date, $numbers, $queue, $isBpjs, $bpjsNumber, $notesParts) {
            if ($doctor && ($queue->remainingQuota($doctor->id, $date) ?? 0) <= 0) {
                throw ValidationException::withMessages(['doctor_id' => 'Kuota dokter baru saja terisi penuh.']);
            }

            $patient = null;
            $phone = trim((string) ($data['phone'] ?? ''));
            $nikInput = trim((string) ($data['nik'] ?? ''));
            $birthDateInput = Carbon::parse($data['birth_date'])->toDateString();

            if ($phone !== '') {
                $candidates = Patient::query()
                    ->where('phone', $phone)
                    ->where('is_active', true)
                    ->get();

                $patient = $candidates->first(function (Patient $candidate) use ($birthDateInput, $nikInput) {
                    $birthMatch = $candidate->birth_date?->toDateString() === $birthDateInput;
                    $nikMatch = $nikInput !== '' && $candidate->nik === $nikInput;

                    return $birthMatch || $nikMatch;
                });
            }

            if (! $patient) {
                // NIK bersifat unik di database; bila NIK yang diisi sudah
                // terdaftar (mis. pasien lama dengan nomor HP berbeda),
                // simpan tanpa NIK agar reservasi tidak gagal.
                $nik = $data['nik'] ?? null;
                if ($nik && Patient::query()->withTrashed()->where('nik', $nik)->exists()) {
                    $nik = null;
                }

                $patient = Patient::query()->create([
                    'no_rm' => $numbers->patientNumber(),
                    'name' => $data['name'],
                    'nik' => $nik,
                    'bpjs_number' => $bpjsNumber,
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'phone' => $phone !== '' ? $phone : null,
                    'address' => $data['address'] ?? null,
                    'allergies' => $data['allergies'] ?? null,
                    'is_active' => true,
                ]);
            } elseif ($bpjsNumber && $patient->bpjs_number !== $bpjsNumber) {
                $patient->update(['bpjs_number' => $bpjsNumber]);
            }

            // Prefix antrean mengikuti pola pendaftaran loket.
            $prefixes = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];
            $prefix = $prefixes[$polyclinic->code] ?? strtoupper(substr($polyclinic->code, 0, 1));

            return Visit::query()->create([
                'no_kunjungan' => $numbers->visitNumber($date->toDateString()),
                'patient_id' => $patient->id,
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor?->id,
                'visit_date' => $date->toDateString(),
                'queue_number' => $queue->nextQueueNumber($polyclinic->id, $date),
                'queue_prefix' => $prefix,
                'status' => Visit::STATUS_MENUNGGU,
                'visit_type' => $isBpjs ? 'asuransi' : 'umum',
                'bpjs_number' => $bpjsNumber,
                'complaint' => $data['complaint'] ?? null,
                'notes' => $notesParts !== [] ? implode(' ', $notesParts) : null,
                'check_in_at' => null,
                'created_by' => null,
            ]);
        });

        $visit->load(['patient', 'polyclinic', 'doctor.user']);

        $this->storeReservationSession($request, $visit, $polyUnknown);

        return redirect()->route('portal.confirmation');
    }

    /**
     * Cari reservasi aktif lintas perangkat memakai No. HP / No. Kunjungan + Tanggal Lahir.
     */
    public function lookup(Request $request)
    {
        $data = $request->validate([
            'lookup_query' => ['required', 'string', 'max:40'],
            'lookup_birth_date' => ['required', 'date', 'before:today'],
        ], [
            'lookup_query.required' => 'Masukkan No. HP atau No. Kunjungan Anda.',
            'lookup_birth_date.required' => 'Tanggal lahir wajib diisi untuk verifikasi.',
        ]);

        $query = trim($data['lookup_query']);
        $birthDate = Carbon::parse($data['lookup_birth_date'])->toDateString();

        $visit = Visit::query()
            ->with(['patient', 'polyclinic', 'doctor.user'])
            ->whereDate('visit_date', '>=', today())
            ->whereIn('status', Visit::ACTIVE_STATUSES)
            ->whereHas('patient', function ($q) use ($birthDate, $query) {
                $q->whereDate('birth_date', $birthDate)
                    ->where(function ($inner) use ($query) {
                        $inner->where('phone', $query);
                    });
            })
            ->latest('id')
            ->first();

        if (! $visit) {
            $visit = Visit::query()
                ->with(['patient', 'polyclinic', 'doctor.user'])
                ->whereDate('visit_date', '>=', today())
                ->whereIn('status', Visit::ACTIVE_STATUSES)
                ->where('no_kunjungan', $query)
                ->whereHas('patient', fn ($q) => $q->whereDate('birth_date', $birthDate))
                ->latest('id')
                ->first();
        }

        if (! $visit) {
            return back()
                ->withInput()
                ->with('lookup_open', true)
                ->withErrors(['lookup_query' => 'Antrean aktif tidak ditemukan. Periksa kembali No. HP / No. Kunjungan dan tanggal lahir Anda.']);
        }

        $this->storeReservationSession($request, $visit, str_contains((string) $visit->notes, 'Poli dipilih pasien: Belum tahu'));

        return redirect()->route('portal.confirmation');
    }

    protected function storeReservationSession(Request $request, Visit $visit, bool $polyUnknown = false): void
    {
        $visit->loadMissing(['patient', 'polyclinic', 'doctor.user']);
        $isBpjs = $visit->visit_type === 'asuransi' && ! empty($visit->bpjs_number);

        $request->session()->put('portal_reservation', [
            'visit_id' => $visit->id,
            'queue_code' => $visit->queue_code,
            'no_kunjungan' => $visit->no_kunjungan,
            'patient_name' => $visit->patient?->name ?? 'Pasien',
            'polyclinic' => ($visit->polyclinic?->name ?? '-').($polyUnknown ? ' (Pilihan: Belum tahu)' : ''),
            'doctor' => $visit->doctor?->user?->name ?? 'Ditentukan di klinik',
            'visit_date' => $visit->visit_date->locale('id')->translatedFormat('l, j F Y'),
            'visit_type' => $isBpjs ? 'BPJS' : 'Umum',
            'bpjs_number' => $visit->bpjs_number,
            'status_url' => URL::signedRoute('portal.status', ['visit' => $visit]),
            'ticket_url' => URL::signedRoute('portal.ticket', ['visit' => $visit, 'nama' => $visit->patient?->name ?? 'Pasien']),
        ]);
    }

    public function confirmation(Request $request)
    {
        $reservation = $request->session()->get('portal_reservation');

        if (! $reservation) {
            return redirect()->route('portal.create');
        }

        return view('portal.confirmation', compact('reservation'));
    }

    /**
     * Status antrean real-time (JSON publik bertanda tangan) untuk halaman konfirmasi.
     * Tidak mengembalikan data pribadi pasien lain.
     */
    public function status(Visit $visit)
    {
        $visit->load(['polyclinic', 'doctor.user']);

        $currentCalled = Visit::query()
            ->whereDate('visit_date', $visit->visit_date)
            ->where('polyclinic_id', $visit->polyclinic_id)
            ->where('status', Visit::STATUS_DIPANGGIL)
            ->whereNotNull('called_at')
            ->latest('called_at')
            ->first();

        $aheadCount = $visit->status === Visit::STATUS_MENUNGGU
            ? Visit::query()
                ->whereDate('visit_date', $visit->visit_date)
                ->where('polyclinic_id', $visit->polyclinic_id)
                ->where('status', Visit::STATUS_MENUNGGU)
                ->where('queue_number', '<', $visit->queue_number)
                ->count()
            : 0;

        return response()->json([
            'my_queue_code' => $visit->queue_code,
            'my_status' => $visit->status,
            'my_status_label' => $visit->status_label,
            'polyclinic' => $visit->polyclinic?->name ?? '-',
            'doctor' => $visit->doctor?->user?->name ?? 'Ditentukan di klinik',
            'current_called_code' => $currentCalled?->queue_code,
            'ahead_count' => $aheadCount,
            'updated_at' => now()->format('H:i:s'),
        ]);
    }

    public function ticket(Request $request, Visit $visit)
    {
        if ($visit->status === Visit::STATUS_BATAL) {
            abort(404);
        }

        $visit->load(['polyclinic', 'doctor.user']);
        $patientName = trim((string) $request->query('nama', '')) ?: 'Pasien';

        $pdf = Pdf::loadView('registrations.ticket-pdf', [
            'visit' => $visit,
            'clinic' => setting(),
            'patientName' => $patientName,
            'isPortal' => true,
        ])->setPaper('a6');

        return $pdf->download("bukti-antrean-{$visit->queue_code}.pdf");
    }
}
