<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Services\QueueService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PortalController extends Controller
{
    public function create()
    {
        $polyclinics = Polyclinic::query()->active()->get();
        $doctors = Doctor::query()->active()->with(['user', 'polyclinic'])->get();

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

        $date = Carbon::parse($validated['date'])->startOfDay();
        $schedule = $queue->effectiveSchedule((int) $validated['doctor_id'], $date);
        $remaining = $queue->remainingQuota((int) $validated['doctor_id'], $date);

        return response()->json([
            'available' => (bool) ($schedule['available'] ?? false),
            'start_time' => $schedule['start_time'] ?? null,
            'end_time' => $schedule['end_time'] ?? null,
            'quota' => $schedule['quota'] ?? 0,
            'booked' => $queue->bookedCount((int) $validated['doctor_id'], $date),
            'remaining' => $remaining,
            'reason' => $schedule['reason'] ?? null,
        ]);
    }

    public function store(Request $request, DocumentNumberService $numbers, QueueService $queue)
    {
        $data = $request->validate([
            'polyclinic_id' => ['required', 'exists:polyclinics,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'visit_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(14)->toDateString()],
            'name' => ['required', 'string', 'max:120'],
            'nik' => ['nullable', 'digits:16'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:L,P'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'complaint' => ['nullable', 'string', 'max:1000'],
        ], [
            'visit_date.after_or_equal' => 'Tanggal kunjungan tidak boleh di masa lalu.',
            'visit_date.before_or_equal' => 'Reservasi hanya dapat dibuat maksimal 14 hari ke depan.',
        ]);

        $polyclinic = Polyclinic::query()->where('is_active', true)->findOrFail($data['polyclinic_id']);
        $doctor = Doctor::query()->where('is_active', true)->with('user')->findOrFail($data['doctor_id']);
        $date = Carbon::parse($data['visit_date'])->startOfDay();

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

        $visit = DB::transaction(function () use ($data, $polyclinic, $doctor, $date, $numbers, $queue) {
            if (($queue->remainingQuota($doctor->id, $date) ?? 0) <= 0) {
                throw ValidationException::withMessages(['doctor_id' => 'Kuota dokter baru saja terisi penuh.']);
            }

            $patient = null;
            $phone = trim((string) ($data['phone'] ?? ''));

            if ($phone !== '') {
                $patient = Patient::query()
                    ->where('phone', $phone)
                    ->where('is_active', true)
                    ->first();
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
                    'birth_date' => $data['birth_date'],
                    'gender' => $data['gender'],
                    'phone' => $phone !== '' ? $phone : null,
                    'address' => $data['address'] ?? null,
                    'allergies' => $data['allergies'] ?? null,
                    'is_active' => true,
                ]);
            }

            // Prefix antrean mengikuti pola pendaftaran loket.
            $prefixes = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];
            $prefix = $prefixes[$polyclinic->code] ?? strtoupper(substr($polyclinic->code, 0, 1));

            return Visit::query()->create([
                'no_kunjungan' => $numbers->visitNumber($date->toDateString()),
                'patient_id' => $patient->id,
                'polyclinic_id' => $polyclinic->id,
                'doctor_id' => $doctor->id,
                'visit_date' => $date->toDateString(),
                'queue_number' => $queue->nextQueueNumber($polyclinic->id, $date),
                'queue_prefix' => $prefix,
                'status' => Visit::STATUS_MENUNGGU,
                'visit_type' => 'umum',
                'complaint' => $data['complaint'] ?? null,
                'check_in_at' => null,
                'created_by' => null,
            ]);
        });

        $visit->load(['patient', 'polyclinic', 'doctor.user']);

        return redirect()->route('portal.confirmation')->with('portal_reservation', [
            'queue_code' => $visit->queue_code,
            'no_kunjungan' => $visit->no_kunjungan,
            'patient_name' => $visit->patient->name,
            'polyclinic' => $visit->polyclinic->name,
            'doctor' => $visit->doctor->user?->name ?? '-',
            'visit_date' => $visit->visit_date->locale('id')->translatedFormat('l, j F Y'),
        ]);
    }

    public function confirmation()
    {
        $reservation = session('portal_reservation');

        if (! $reservation) {
            return redirect()->route('portal.create');
        }

        return view('portal.confirmation', compact('reservation'));
    }
}
