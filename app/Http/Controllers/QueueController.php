<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class QueueController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Visit::class);

        $status = $request->query('status', 'aktif');
        $polyclinicId = $request->query('polyclinic_id');

        // Dokter hanya boleh melihat antrean pada polinya dan pasien yang
        // memilih dia sebagai dokter. Pembatasan ini di sisi server, bukan UI.
        $isDoctor = $request->user()->hasRole('dokter');
        $doctorProfile = $isDoctor
            ? Doctor::query()->where('user_id', $request->user()->id)->first()
            : null;

        if ($doctorProfile) {
            $polyclinicId = $doctorProfile->polyclinic_id;
        }

        $scope = function ($query) use ($isDoctor, $doctorProfile, $polyclinicId) {
            $query->whereDate('visit_date', today());

            if ($isDoctor) {
                if ($doctorProfile) {
                    $query->where('polyclinic_id', $doctorProfile->polyclinic_id)
                        ->where('doctor_id', $doctorProfile->id);
                } else {
                    $query->whereNull('visits.id');
                }

                return;
            }

            if ($polyclinicId) {
                $query->where('polyclinic_id', $polyclinicId);
            }
        };

        $visits = Visit::query()
            ->tap($scope)
            ->with(['patient', 'polyclinic', 'doctor.user', 'latestVitalSign'])
            ->when($status === 'aktif', fn ($query) => $query->active())
            ->when($status === 'selesai', fn ($query) => $query->where('status', 'selesai'))
            ->when($status === 'batal', fn ($query) => $query->where('status', 'batal'))
            ->when(! in_array($status, ['aktif', 'selesai', 'batal', 'semua'], true), fn ($query) => $query->where('status', $status))
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->paginate(20)
            ->withQueryString();

        $todayVisits = Visit::query()->tap($scope)->get();
        $stats = [
            'total' => $todayVisits->count(),
            'menunggu' => $todayVisits->where('status', 'menunggu')->count(),
            'dipanggil' => $todayVisits->where('status', 'dipanggil')->count(),
            'dilayani' => $todayVisits->whereIn('status', ['diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran'])->count(),
            'selesai' => $todayVisits->where('status', 'selesai')->count(),
        ];

        $polyclinics = $doctorProfile
            ? Polyclinic::query()->active()->whereKey($doctorProfile->polyclinic_id)->get()
            : Polyclinic::query()->active()->get();

        // D-3: definisi sama dengan layar TV — hanya kunjungan berstatus
        // dipanggil dengan called_at terbaru.
        $latestCall = Visit::query()
            ->tap($scope)
            ->where('status', Visit::STATUS_DIPANGGIL)
            ->whereNotNull('called_at')
            ->latest('called_at')
            ->first();

        $waiting = Visit::query()
            ->tap($scope)
            ->where('status', Visit::STATUS_MENUNGGU)
            ->with('polyclinic')
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->orderBy('id')
            ->get();

        $nextByPoly = $waiting->groupBy('polyclinic_id')->map(fn ($group) => [
            'visit' => $group->first(),
            'count' => $group->count(),
        ]);

        $nextWaiting = $polyclinicId
            ? ($nextByPoly->get((int) $polyclinicId)['visit'] ?? null)
            : $waiting->first();

        return view('queues.index', compact('visits', 'stats', 'polyclinics', 'status', 'latestCall', 'polyclinicId', 'nextWaiting', 'nextByPoly'));
    }

    public function display()
    {
        $visits = Visit::query()
            ->whereDate('visit_date', today())
            ->active()
            ->with(['polyclinic', 'doctor.user'])
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->get();

        // D-3: "panggilan terakhir" TV = kunjungan yang MASIH berstatus
        // dipanggil dengan called_at terbaru. Kunjungan yang sudah lanjut
        // diperiksa dokter / menunggu pembayaran bukan lagi "sedang dipanggil".
        $called = Visit::query()
            ->whereDate('visit_date', today())
            ->active()
            ->where('status', Visit::STATUS_DIPANGGIL)
            ->whereNotNull('called_at')
            ->with(['polyclinic', 'doctor.user'])
            ->latest('called_at')
            ->first();

        return view('queues.display', compact('visits', 'called'));
    }

    public function callNext(Request $request)
    {
        $data = $request->validate([
            'polyclinic_id' => ['nullable', 'integer', 'exists:polyclinics,id'],
        ]);

        $next = Visit::query()
            ->whereDate('visit_date', today())
            ->where('status', Visit::STATUS_MENUNGGU)
            ->when($data['polyclinic_id'] ?? null, fn ($query, $id) => $query->where('polyclinic_id', $id))
            ->orderBy('queue_number')
            ->orderBy('id')
            ->first();

        if (! $next) {
            return back()->with('error', 'Tidak ada antrean berstatus menunggu pada poli yang dipilih.');
        }

        $next->update([
            'status' => Visit::STATUS_DIPANGGIL,
            'called_at' => now(),
        ]);

        $this->notifyCalled($next);

        return back()->with('success', "Antrean berikutnya {$next->queue_code} dipanggil.");
    }

    public function call(Visit $visit)
    {
        $this->authorize('update', $visit);

        if ($visit->status === Visit::STATUS_MENUNGGU || $visit->status === Visit::STATUS_DIPANGGIL) {
            $visit->update([
                'status' => Visit::STATUS_DIPANGGIL,
                'called_at' => now(),
            ]);

            $this->notifyCalled($visit);

            return back()->with('success', "Antrean {$visit->queue_code} dipanggil.");
        }

        return back()->with('error', 'Hanya pasien berstatus menunggu yang dapat dipanggil.');
    }

    public function updateStatus(Request $request, Visit $visit)
    {
        $this->authorize('update', $visit);

        $data = $request->validate([
            'status' => ['required', Rule::in([
                Visit::STATUS_DIPANGGIL,
                Visit::STATUS_PERAWAT,
                Visit::STATUS_DOKTER,
                Visit::STATUS_BAYAR,
                Visit::STATUS_SELESAI,
                Visit::STATUS_BATAL,
            ])],
        ]);

        $target = $data['status'];

        if ($target === Visit::STATUS_BATAL && $visit->invoice?->payments()->exists()) {
            return back()->with('error', 'Kunjungan yang sudah memiliki pembayaran tidak dapat dibatalkan.');
        }

        if ($visit->status === Visit::STATUS_SELESAI) {
            return back()->with('error', 'Kunjungan sudah selesai dan tidak dapat diubah.');
        }

        $visit->update([
            'status' => $target,
            'called_at' => $target === Visit::STATUS_DIPANGGIL ? now() : $visit->called_at,
            'finished_at' => $target === Visit::STATUS_SELESAI ? now() : $visit->finished_at,
        ]);

        activity('antrean')
            ->performedOn($visit)
            ->causedBy($request->user())
            ->withProperties(['status' => $target])
            ->log('Perubahan status antrean menjadi '.($visit->status_label));

        return back()->with('success', "Status antrean {$visit->queue_code} diperbarui menjadi {$visit->status_label}.");
    }

    /**
     * Kirim notifikasi "nomor antrean dipanggil" ke pasien.
     * Notifikasi tidak boleh menggagalkan pemanggilan antrean.
     */
    protected function notifyCalled(Visit $visit): void
    {
        try {
            app(NotificationService::class)->notifyPatientCalled($visit);
        } catch (Throwable) {
            // Abaikan: pemanggilan antrean tetap berhasil.
        }
    }
}
