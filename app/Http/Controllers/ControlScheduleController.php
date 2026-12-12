<?php

namespace App\Http\Controllers;

use App\Models\MedicalRecord;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Support\DoctorDataScope;
use Illuminate\Http\Request;

/**
 * Daftar jadwal kontrol (N-6): RME yang punya follow_up_date.
 *
 * Filter: rentang tanggal (from/to), poli, dokter, status
 * (mendatang / terlewat / semua). Terlewat = follow_up_date < hari ini.
 * Dokter hanya melihat kontrol pasiennya sendiri (DoctorDataScope).
 */
class ControlScheduleController extends Controller
{
    use DoctorDataScope;

    public function index(Request $request)
    {
        $this->authorize('viewAny', MedicalRecord::class);

        $status = $request->query('status', 'mendatang');
        $status = in_array($status, ['mendatang', 'terlewat', 'semua'], true) ? $status : 'mendatang';

        $base = $this->scopeViaVisit(MedicalRecord::query())
            ->whereNotNull('follow_up_date')
            ->whereHas('visit', fn ($query) => $query->where('status', '!=', Visit::STATUS_BATAL))
            ->whereHas('patient', fn ($query) => $query->whereNull('deleted_at')->where('is_active', true))
            ->with(['visit.patient', 'visit.polyclinic', 'doctor.user'])
            ->when($request->filled('from'), fn ($query) => $query->whereDate('follow_up_date', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('follow_up_date', '<=', $request->query('to')))
            ->when($request->filled('polyclinic_id'), fn ($query) => $query->whereHas('visit', fn ($sub) => $sub->where('polyclinic_id', $request->query('polyclinic_id'))))
            ->when($request->filled('doctor_id'), fn ($query) => $query->where('doctor_id', $request->query('doctor_id')));

        $records = (clone $base)
            ->when($status === 'mendatang', fn ($query) => $query->whereDate('follow_up_date', '>=', today()))
            ->when($status === 'terlewat', fn ($query) => $query->whereDate('follow_up_date', '<', today()))
            ->orderBy('follow_up_date')
            ->orderBy('id')
            ->paginate(14)
            ->withQueryString();

        $stats = [
            'total' => (clone $base)->count(),
            'mendatang' => (clone $base)->whereDate('follow_up_date', '>=', today())->count(),
            'terlewat' => (clone $base)->whereDate('follow_up_date', '<', today())->count(),
        ];

        $polyclinics = Polyclinic::query()->active()
            ->when($this->scopedDoctor(), fn ($query, $doctor) => $query->whereKey($doctor->polyclinic_id))
            ->get();

        $doctors = \App\Models\Doctor::query()->with('user')
            ->when($this->scopedDoctor(), fn ($query, $doctor) => $query->whereKey($doctor->id))
            ->orderBy('id')
            ->get();

        return view('control.index', compact('records', 'stats', 'status', 'polyclinics', 'doctors'));
    }
}
