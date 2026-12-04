<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Visit;
use App\Models\VisitProcedure;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProcedureController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Visit::class);

        $q = trim((string) $request->query('q'));

        $visits = Visit::query()
            ->whereDate('visit_date', today())
            ->with(['patient', 'polyclinic', 'doctor.user'])
            ->withCount('procedures')
            ->withSum('procedures', 'subtotal')
            ->when($q !== '', fn ($query) => $query->whereHas('patient', fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%")))
            ->whereNotIn('status', [Visit::STATUS_BATAL])
            ->orderBy('queue_number')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'visits' => Visit::query()->whereDate('visit_date', today())->count(),
            'with_procedures' => Visit::query()->whereDate('visit_date', today())->whereHas('procedures')->count(),
            'procedures' => VisitProcedure::query()->whereHas('visit', fn ($query) => $query->whereDate('visit_date', today()))->count(),
            'value' => (float) VisitProcedure::query()->whereHas('visit', fn ($query) => $query->whereDate('visit_date', today()))->sum('subtotal'),
        ];

        return view('procedures.index', compact('visits', 'stats', 'q'));
    }

    public function manage(Visit $visit)
    {
        $this->authorize('viewAny', Visit::class);

        $visit->load(['patient', 'polyclinic', 'doctor.user', 'latestVitalSign', 'invoice', 'procedures.service', 'procedures.performer']);

        $services = Service::query()->active()->whereIn('category', ['tindakan', 'konsultasi'])->get();

        return view('procedures.manage', compact('visit', 'services'));
    }

    public function store(Request $request, Visit $visit, InvoiceService $invoices)
    {
        $this->authorize('create', \App\Models\VisitProcedure::class);

        if ($visit->invoice?->status === 'lunas') {
            return back()->with('error', 'Tagihan kunjungan sudah lunas. Tindakan tidak dapat ditambahkan.');
        }

        $data = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'qty' => ['required', 'integer', 'between:1,50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = Service::query()->findOrFail($data['service_id']);

        $procedure = $visit->procedures()->create([
            'service_id' => $service->id,
            'performed_by' => $request->user()->id,
            'qty' => $data['qty'],
            'unit_price' => $service->price,
            'subtotal' => (float) $service->price * $data['qty'],
            'notes' => $data['notes'] ?? null,
        ]);

        if ($visit->invoice) {
            $invoices->generateForVisit($visit->fresh(), $request->user());
        }

        activity('tindakan')
            ->performedOn($procedure)
            ->causedBy($request->user())
            ->withProperties(['service' => $service->name, 'qty' => $data['qty']])
            ->log('Menambahkan tindakan medis');

        return back()->with('success', "Tindakan {$service->name} berhasil ditambahkan.");
    }

    public function destroy(VisitProcedure $procedure, InvoiceService $invoices)
    {
        $this->authorize('delete', $procedure);

        if ($procedure->visit?->invoice?->status === 'lunas') {
            return back()->with('error', 'Tagihan kunjungan sudah lunas. Tindakan tidak dapat dihapus.');
        }

        $visit = $procedure->visit;
        $name = $procedure->service?->name ?? 'Tindakan';
        $procedure->delete();

        if ($visit?->invoice) {
            $invoices->generateForVisit($visit->fresh(), auth()->user());
        }

        return back()->with('success', "{$name} dihapus dari kunjungan.");
    }
}