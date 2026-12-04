<?php

namespace App\Http\Controllers;

use App\Exports\ReportExport;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Polyclinic;
use App\Models\Visit;
use App\Models\VisitProcedure;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('reports.view');

        $report = $this->buildReport($request);

        return view('reports.index', $report);
    }

    public function pdf(Request $request)
    {
        $this->authorize('reports.export');

        $report = $this->buildReport($request);

        $pdf = Pdf::loadView('reports.pdf', $report)
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-'.$report['type'].'-'.$report['from']->format('Ymd').'-'.$report['to']->format('Ymd').'.pdf');
    }

    public function excel(Request $request)
    {
        $this->authorize('reports.export');

        $report = $this->buildReport($request);

        return Excel::download(
            new ReportExport($report),
            'laporan-'.$report['type'].'-'.$report['from']->format('Ymd').'-'.$report['to']->format('Ymd').'.xlsx'
        );
    }

    protected function buildReport(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'polyclinic_id' => ['nullable', 'exists:polyclinics,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'type' => ['nullable', 'in:visits,revenue,services'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : today()->subDays(29)->startOfDay();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : today()->endOfDay();
        $polyclinicId = $validated['polyclinic_id'] ?? null;
        $doctorId = $validated['doctor_id'] ?? null;
        $type = $validated['type'] ?? 'visits';

        $visitFilter = function ($query) use ($from, $to, $polyclinicId, $doctorId) {
            $query->whereDate('visit_date', '>=', $from->toDateString())->whereDate('visit_date', '<=', $to->toDateString())
                ->when($polyclinicId, fn ($sub) => $sub->where('polyclinic_id', $polyclinicId))
                ->when($doctorId, fn ($sub) => $sub->where('doctor_id', $doctorId));
        };

        $visits = Visit::query()
            ->whereDate('visit_date', '>=', $from->toDateString())->whereDate('visit_date', '<=', $to->toDateString())
            ->when($polyclinicId, fn ($query) => $query->where('polyclinic_id', $polyclinicId))
            ->when($doctorId, fn ($query) => $query->where('doctor_id', $doctorId))
            ->with(['patient', 'polyclinic', 'doctor.user', 'invoice'])
            ->orderBy('visit_date')
            ->orderBy('queue_number')
            ->get();

        $payments = Payment::query()
            ->whereBetween('paid_at', [$from, $to])
            ->when($polyclinicId || $doctorId, fn ($query) => $query->whereHas('invoice.visit', $visitFilter))
            ->get();

        $procedures = VisitProcedure::query()
            ->whereHas('visit', $visitFilter)
            ->with('service')
            ->get();

        $diagnoses = MedicalRecord::query()
            ->whereHas('visit', $visitFilter)
            ->whereNotNull('diagnosis')
            ->where('diagnosis', '!=', '')
            ->get(['diagnosis']);

        $newPatients = Patient::query()->whereBetween('created_at', [$from, $to])->count();

        $revenue = (float) $payments->sum('amount');
        $invoiceTotal = (float) $visits->sum(fn ($visit) => (float) ($visit->invoice?->grand_total ?? 0));
        $outstanding = (float) $visits->sum(fn ($visit) => (float) ($visit->invoice?->remaining ?? 0));

        $summary = [
            'visits' => $visits->count(),
            'completed' => $visits->where('status', 'selesai')->count(),
            'cancelled' => $visits->where('status', 'batal')->count(),
            'revenue' => $revenue,
            'invoice_total' => $invoiceTotal,
            'outstanding' => $outstanding,
            'new_patients' => $newPatients,
            'average_revenue' => $visits->count() > 0 ? $revenue / $visits->count() : 0,
            'completion_rate' => $visits->count() > 0 ? round($visits->where('status', 'selesai')->count() / $visits->count() * 100, 1) : 0,
            'paid_invoices' => $visits->filter(fn ($visit) => $visit->invoice?->status === 'lunas')->count(),
        ];

        $daily = collect();
        $cursor = $from->copy()->startOfDay();
        while ($cursor <= $to) {
            $dateKey = $cursor->toDateString();
            $daily->push([
                'label' => $cursor->locale('id')->translatedFormat('j M'),
                'date' => $dateKey,
                'visits' => $visits->filter(fn ($visit) => $visit->visit_date?->toDateString() === $dateKey)->count(),
                'revenue' => (float) $payments->filter(fn ($payment) => $payment->paid_at?->toDateString() === $dateKey)->sum('amount'),
            ]);
            $cursor->addDay();
        }

        $byPoly = $visits->groupBy('polyclinic_id')->map(function ($group) use ($visits) {
            $poly = $group->first()->polyclinic;

            return [
                'name' => $poly?->name ?? '-',
                'color' => $poly?->color ?? '#4f46e5',
                'count' => $group->count(),
                'percent' => $visits->count() > 0 ? round($group->count() / $visits->count() * 100, 1) : 0,
            ];
        })->sortByDesc('count')->values();

        $byDoctor = $visits->groupBy('doctor_id')->map(function ($group) {
            return [
                'name' => $group->first()->doctor?->user?->name ?? '-',
                'count' => $group->count(),
            ];
        })->sortByDesc('count')->values();

        $services = $procedures->groupBy('service_id')->map(function ($group) {
            $service = $group->first()->service;

            return [
                'name' => $service?->name ?? 'Tindakan lain',
                'category' => $service?->category ?? 'tindakan',
                'qty' => $group->sum('qty'),
                'revenue' => (float) $group->sum('subtotal'),
            ];
        })->sortByDesc('revenue')->values();

        $diagnosisRows = $diagnoses->groupBy('diagnosis')->map(fn ($group, $name) => [
            'name' => $name,
            'count' => $group->count(),
        ])->sortByDesc('count')->take(8)->values();

        $paymentMethods = collect(Payment::$methods)->map(function ($label, $method) use ($payments) {
            $rows = $payments->where('method', $method);

            return [
                'method' => $method,
                'label' => $label,
                'count' => $rows->count(),
                'amount' => (float) $rows->sum('amount'),
            ];
        })->values();

        return [
            'from' => $from,
            'to' => $to,
            'type' => $type,
            'filters' => [
                'polyclinic_id' => $polyclinicId,
                'doctor_id' => $doctorId,
            ],
            'polyclinics' => Polyclinic::query()->orderBy('name')->get(),
            'doctors' => Doctor::query()->with('user')->get(),
            'summary' => $summary,
            'daily' => $daily,
            'byPoly' => $byPoly,
            'byDoctor' => $byDoctor,
            'services' => $services,
            'diagnoses' => $diagnosisRows,
            'paymentMethods' => $paymentMethods,
            'visits' => $visits,
        ];
    }
}