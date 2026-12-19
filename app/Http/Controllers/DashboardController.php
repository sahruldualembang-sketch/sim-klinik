<?php

namespace App\Http\Controllers;

use App\Models\DoctorSchedule;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Visit;
use App\Services\QueueService;
use App\Support\DoctorDataScope;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    use DoctorDataScope;

    public function __invoke(QueueService $queueService)
    {
        $today = today();
        $yesterday = today()->subDay();

        $visitsToday = Visit::query()->whereDate('visit_date', $today)->count();
        $visitsYesterday = Visit::query()->whereDate('visit_date', $yesterday)->count();
        $activeQueue = Visit::query()->whereDate('visit_date', $today)->active()->count();
        $completedToday = Visit::query()->whereDate('visit_date', $today)->where('status', Visit::STATUS_SELESAI)->count();
        $patientsTotal = Patient::query()->count();
        $newPatientsMonth = Patient::query()->where('created_at', '>=', $today->copy()->startOfMonth())->count();

        $revenueToday = (float) Payment::query()->whereDate('paid_at', $today)->sum('amount');
        $revenueYesterday = (float) Payment::query()->whereDate('paid_at', $yesterday)->sum('amount');

        $invoicesToday = Invoice::query()
            ->whereHas('visit', fn ($query) => $query->whereDate('visit_date', $today))
            ->get();
        $paidInvoices = $invoicesToday->where('status', 'lunas')->count();
        $unpaidInvoices = $invoicesToday->whereIn('status', ['belum_bayar', 'sebagian'])->count();

        $trend = collect(range(6, 0))->map(function (int $daysAgo) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->locale('id')->translatedFormat('D'),
                'full' => $date->locale('id')->translatedFormat('j M'),
                'date' => $date->toDateString(),
                'visits' => Visit::query()->whereDate('visit_date', $date)->count(),
                'completed' => Visit::query()->whereDate('visit_date', $date)->where('status', Visit::STATUS_SELESAI)->count(),
            ];
        });

        $trendMax = max(1, $trend->max('visits'));

        $todayVisits = Visit::query()->whereDate('visit_date', $today)->with('polyclinic')->get();
        $polyStats = $todayVisits->groupBy('polyclinic_id')->map(function (Collection $group) use ($todayVisits) {
            $poly = $group->first()->polyclinic;

            return [
                'name' => $poly?->name ?? 'Lainnya',
                'color' => $poly?->color ?? '#4f46e5',
                'count' => $group->count(),
                'percent' => $todayVisits->count() > 0 ? round($group->count() / $todayVisits->count() * 100, 1) : 0,
            ];
        })->sortByDesc('count')->values();

        $schedules = DoctorSchedule::query()
            ->where('day_of_week', $today->dayOfWeek)
            ->where('is_active', true)
            ->whereHas('doctor', fn ($query) => $query->where('is_active', true))
            ->with(['doctor.user', 'polyclinic'])
            ->orderBy('start_time')
            ->get()
            ->map(function ($schedule) use ($queueService, $today) {
                $booked = $queueService->bookedCount($schedule->doctor_id, $today);

                return [
                    'doctor' => $schedule->doctor?->user?->name ?? 'Dokter',
                    'polyclinic' => $schedule->polyclinic?->name ?? '-',
                    'time' => $schedule->time_range,
                    'booked' => $booked,
                    'quota' => $schedule->quota,
                    'percent' => min(100, $schedule->quota > 0 ? round($booked / $schedule->quota * 100) : 0),
                ];
            });

        $queueQuery = Visit::query()
            ->whereDate('visit_date', $today)
            ->active()
            ->with(['patient', 'polyclinic', 'doctor.user'])
            ->orderBy('polyclinic_id')
            ->orderBy('queue_number');

        $this->scopeVisitRecords($queueQuery);
        $queueList = $queueQuery->limit(8)->get();

        $recentActivities = auth()->user()?->can('audit.view')
            ? Activity::query()->with('causer')->latest()->limit(6)->get()
            : collect();

        $patientGrowth = $this->patientGrowth();
        $newPatientsLastMonth = $patientGrowth->sum('count');

        $growth = [
            'months' => $patientGrowth,
            'max' => max(1, $patientGrowth->max('count')),
            'new_total' => $newPatientsLastMonth,
        ];

        $yesterdayRevenue = $revenueYesterday;
        $revenueChange = $yesterdayRevenue > 0 ? round((($revenueToday - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1) : ($revenueToday > 0 ? 100 : 0);
        $visitChange = $visitsYesterday > 0 ? round((($visitsToday - $visitsYesterday) / $visitsYesterday) * 100, 1) : ($visitsToday > 0 ? 100 : 0);

        $paymentSummary = [
            'paid' => $paidInvoices,
            'unpaid' => $unpaidInvoices,
            'paid_amount' => (float) $invoicesToday->where('status', 'lunas')->sum('grand_total'),
            'unpaid_amount' => (float) $invoicesToday->whereIn('status', ['belum_bayar', 'sebagian'])->sum(
                fn (Invoice $invoice) => max(0, (float) $invoice->grand_total - (float) $invoice->paid_amount)
            ),
        ];

        // D-2: widget keuangan hanya untuk peran yang berhak melihat angka
        // keuangan (admin, kasir, keuangan, pemilik). Peran lain tetap melihat
        // antrean, jadwal, dan tren kunjungan tanpa angka keuangan apa pun.
        $showFinance = auth()->user()?->hasAnyRole(['admin', 'kasir', 'keuangan', 'pemilik']) ?? false;

        return view('dashboard', compact(
            'visitsToday', 'visitsYesterday', 'activeQueue', 'completedToday', 'patientsTotal',
            'newPatientsMonth', 'revenueToday', 'revenueChange', 'visitChange', 'trend', 'trendMax',
            'polyStats', 'schedules', 'queueList', 'recentActivities', 'growth', 'paymentSummary',
            'showFinance'
        ));
    }

    protected function patientGrowth(): Collection
    {
        $start = today()->copy()->subMonths(5)->startOfMonth();
        $patients = Patient::query()->where('created_at', '>=', $start)->get(['created_at']);

        return collect(range(5, 0))->map(function (int $monthsAgo) use ($patients) {
            $month = today()->copy()->subMonths($monthsAgo)->startOfMonth();
            $count = $patients->filter(fn ($patient) => $patient->created_at->format('Y-m') === $month->format('Y-m'))->count();

            return [
                'label' => $month->locale('id')->translatedFormat('M'),
                'month' => $month->locale('id')->translatedFormat('F Y'),
                'count' => $count,
            ];
        });
    }
}
