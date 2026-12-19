<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Services\NotificationService;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class QueueController extends Controller
{
    use DoctorDataScope;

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

    /**
     * Data layar antrean dalam JSON.
     *
     * Dipakai layar TV untuk memperbarui tampilan tanpa memuat ulang halaman.
     * Layar ini murni visual: suara pengumuman diputar server, bukan browser.
     */
    public function displayData()
    {
        $called = Visit::query()
            ->whereDate('visit_date', today())
            ->active()
            ->where('status', Visit::STATUS_DIPANGGIL)
            ->whereNotNull('called_at')
            ->with(['polyclinic', 'doctor.user'])
            ->latest('called_at')
            ->first();

        $visits = Visit::query()
            ->whereDate('visit_date', today())
            ->active()
            ->with(['polyclinic', 'doctor.user'])
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number')
            ->get();

        return response()->json([
            'announce_sound_enabled' => (bool) setting('announce_sound_enabled', true),
            'called' => $called ? [
                'id' => $called->id,
                'code' => $called->queue_code,
                'poly' => $called->polyclinic?->name,
                'doctor' => $called->doctor?->user?->name,
                'called_at' => $called->called_at?->toISOString(),
                'announcement' => announce_text(
                    $called->queue_code,
                    $called->polyclinic?->name,
                    $called->doctor?->user?->name,
                ),
            ] : null,
            // Daftar antrean per poli. Tanpa ini, daftar di layar TV hanya
            // berubah saat halaman dimuat ulang.
            'groups' => $visits
                ->groupBy('polyclinic_id')
                ->map(function ($polyVisits) {
                    $poly = $polyVisits->first()->polyclinic;

                    return [
                        'poly' => $poly?->name,
                        'color' => $poly?->color ?? '#4f46e5',
                        'count' => $polyVisits->count(),
                        'codes' => $polyVisits->take(10)->pluck('queue_code')->all(),
                        'ids' => $polyVisits->take(10)->pluck('id')->all(),
                    ];
                })
                ->values(),
            'stats' => [
                'total' => $visits->count(),
                'called' => $visits->where('status', Visit::STATUS_DIPANGGIL)->count(),
                'served' => $visits->whereIn('status', [Visit::STATUS_PERAWAT, Visit::STATUS_DOKTER, Visit::STATUS_BAYAR])->count(),
                'waiting' => $visits->where('status', 'menunggu')->count(),
                'polyclinics' => $visits->groupBy('polyclinic_id')->count(),
            ],
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function callNext(Request $request)
    {
        abort_unless($request->user()->can('queues.manage'), 403);

        $data = $request->validate([
            'polyclinic_id' => ['nullable', 'integer', 'exists:polyclinics,id'],
        ]);

        $doctor = $this->scopedDoctor();

        if ($this->doctorRestricted() && ! $doctor) {
            return back()->with('error', 'Profil dokter belum terdaftar.');
        }

        $next = DB::transaction(function () use ($data, $doctor) {
            $candidate = Visit::query()
                ->whereDate('visit_date', today())
                ->where('status', Visit::STATUS_MENUNGGU)
                ->when($data['polyclinic_id'] ?? null, fn ($query, $id) => $query->where('polyclinic_id', $id))
                ->when($doctor, fn ($query) => $query->where('doctor_id', $doctor->id))
                ->orderBy('polyclinic_id')
                ->orderBy('queue_number')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $candidate) {
                return null;
            }

            $candidate->update([
                'status' => Visit::STATUS_DIPANGGIL,
                'called_at' => now(),
            ]);

            return $candidate;
        });

        if (! $next) {
            return back()->with('error', 'Tidak ada antrean berstatus menunggu pada poli yang dipilih.');
        }

        $this->notifyCalled($next);
        $browserText = $this->announceCalled($next);

        $redirect = back()->with('success', "Antrean berikutnya {$next->queue_code} dipanggil.");

        return $browserText ? $redirect->with('announce_browser_text', $browserText) : $redirect;
    }

    public function call(Visit $visit)
    {
        $this->authorize('update', $visit);
        $this->ensureDoctorOwns($visit);

        if (! $visit->visit_date?->isToday()) {
            return back()->with('error', 'Hanya antrean hari ini yang dapat dipanggil.');
        }

        if ($visit->status === Visit::STATUS_MENUNGGU || $visit->status === Visit::STATUS_DIPANGGIL) {
            $visit->update([
                'status' => Visit::STATUS_DIPANGGIL,
                'called_at' => now(),
            ]);

            $this->notifyCalled($visit);
            $browserText = $this->announceCalled($visit);

            $redirect = back()->with('success', "Antrean {$visit->queue_code} dipanggil.");

            return $browserText ? $redirect->with('announce_browser_text', $browserText) : $redirect;
        }

        return back()->with('error', 'Hanya pasien berstatus menunggu yang dapat dipanggil.');
    }

    public function updateStatus(Request $request, Visit $visit)
    {
        $this->authorize('update', $visit);
        $this->ensureDoctorOwns($visit);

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

        if ($target === Visit::STATUS_BATAL && ($visit->invoice()->exists() || $visit->invoice?->payments()->exists())) {
            return back()->with('error', 'Kunjungan yang sudah memiliki tagihan atau pembayaran tidak dapat dibatalkan.');
        }

        if (in_array($visit->status, [Visit::STATUS_SELESAI, Visit::STATUS_BATAL], true)) {
            return back()->with('error', 'Kunjungan sudah selesai atau dibatalkan dan tidak dapat diubah.');
        }

        if ($target === Visit::STATUS_SELESAI && $visit->invoice && $visit->invoice->status !== 'lunas') {
            return back()->with('error', 'Kunjungan dengan tagihan belum lunas tidak dapat ditandai selesai.');
        }

        if (
            $visit->status === Visit::STATUS_BAYAR
            && in_array($target, [Visit::STATUS_DIPANGGIL, Visit::STATUS_PERAWAT, Visit::STATUS_DOKTER], true)
        ) {
            return back()->with('error', 'Kunjungan yang sudah menunggu pembayaran tidak dapat dikembalikan ke pemeriksaan.');
        }

        $visit->update([
            'status' => $target,
            'called_at' => $target === Visit::STATUS_DIPANGGIL ? now() : $visit->called_at,
            'finished_at' => $target === Visit::STATUS_SELESAI ? now() : $visit->finished_at,
        ]);

        // Memanggil ulang lewat perubahan status juga harus terdengar.
        $browserText = null;
        if ($target === Visit::STATUS_DIPANGGIL) {
            $browserText = $this->announceCalled($visit->refresh());
        }

        // Sinkronkan status rujukan internal jika kunjungan tujuan selesai/dibatalkan.
        if (in_array($target, [Visit::STATUS_SELESAI, Visit::STATUS_BATAL], true)) {
            \App\Models\Referral::query()
                ->where('target_visit_id', $visit->id)
                ->update(['status' => $target]);
        }

        activity('antrean')
            ->performedOn($visit)
            ->causedBy($request->user())
            ->withProperties(['status' => $target])
            ->log('Perubahan status antrean menjadi '.($visit->status_label));

        $redirect = back()->with('success', "Status antrean {$visit->queue_code} diperbarui menjadi {$visit->status_label}.");

        return $browserText ? $redirect->with('announce_browser_text', $browserText) : $redirect;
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

    /**
     * Bunyikan pengumuman nomor antrean lewat speaker perangkat ini.
     *
     * Suara tidak lagi diputar browser layar TV (browser memblokir audio
     * tanpa klik pengguna, dan layar TV tidak pernah diklik). Pemutaran
     * dilakukan server sehingga tombol langsung berbunyi.
     *
     * Kegagalan audio tidak boleh menggagalkan pemanggilan antrean.
     */
    protected function announceCalled(Visit $visit): ?string
    {
        $visit->loadMissing(['polyclinic', 'doctor.user']);

        if (! (bool) setting('announce_sound_enabled', true)) {
            return null;
        }

        try {
            app(AnnouncementService::class)->announceVisit($visit);
        } catch (Throwable $e) {
            report($e);
        }

        return announce_text(
            $visit->queue_code,
            $visit->polyclinic?->name,
            $visit->doctor?->user?->name,
        );
    }
}
