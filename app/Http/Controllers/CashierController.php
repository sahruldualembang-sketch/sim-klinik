<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Visit;
use App\Services\InvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use RuntimeException;

class CashierController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Invoice::class);

        $date = $request->filled('date') ? $request->date('date') : today();
        $q = trim((string) $request->query('q'));

        $invoices = Invoice::query()
            ->whereHas('visit', fn ($query) => $query->whereDate('visit_date', $date))
            ->with(['patient', 'visit.polyclinic', 'items'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q) {
                $sub->where('no_invoice', 'like', "%{$q}%")
                    ->orWhereHas('patient', fn ($patient) => $patient->where('name', 'like', "%{$q}%")->orWhere('no_rm', 'like', "%{$q}%"));
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $dayInvoices = Invoice::query()->whereHas('visit', fn ($query) => $query->whereDate('visit_date', $date))->get();
        $dayPayments = Payment::query()->whereDate('paid_at', $date)->get();

        $stats = [
            'revenue' => (float) $dayPayments->sum('amount'),
            'invoices' => $dayInvoices->count(),
            'unpaid' => $dayInvoices->whereIn('status', ['belum_bayar', 'sebagian'])->count(),
            'unpaid_amount' => (float) $dayInvoices->whereIn('status', ['belum_bayar', 'sebagian'])->sum(
                fn (Invoice $invoice) => max(0, (float) $invoice->grand_total - (float) $invoice->paid_amount)
            ),
            'paid_count' => $dayInvoices->where('status', 'lunas')->count(),
            'average' => $dayInvoices->count() > 0 ? (float) $dayInvoices->avg('grand_total') : 0,
        ];

        $readyToBill = Visit::query()
            ->whereDate('visit_date', $date)
            ->whereIn('status', [Visit::STATUS_DOKTER, Visit::STATUS_BAYAR])
            ->doesntHave('invoice')
            ->with(['patient', 'polyclinic', 'procedures'])
            ->get();

        return view('cashier.index', compact('invoices', 'stats', 'date', 'q', 'readyToBill'));
    }

    public function show(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load(['patient', 'visit.polyclinic', 'visit.doctor.user', 'items', 'payments.cashier', 'creator']);

        return view('cashier.show', compact('invoice'));
    }

    public function generate(Visit $visit, InvoiceService $invoices)
    {
        $this->authorize('create', Invoice::class);

        if ($visit->status === Visit::STATUS_BATAL) {
            return back()->with('error', 'Kunjungan yang dibatalkan tidak dapat dibuatkan tagihan.');
        }

        if ($visit->invoice) {
            return redirect()->route('cashier.show', $visit->invoice)->with('success', 'Tagihan sudah tersedia.');
        }

        $invoice = $invoices->generateForVisit($visit, auth()->user());

        activity('tagihan')
            ->performedOn($invoice)
            ->causedBy(auth()->user())
            ->withProperties(['visit' => $visit->no_kunjungan])
            ->log('Membuat tagihan kunjungan');

        return redirect()->route('cashier.show', $invoice)->with('success', "Tagihan {$invoice->no_invoice} berhasil dibuat.");
    }

    public function pay(PaymentRequest $request, Invoice $invoice, InvoiceService $invoices)
    {
        $this->authorize('pay', $invoice);

        try {
            $payment = $invoices->recordPayment($invoice, $request->validated(), $request->user());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('cashier.show', $invoice)
            ->with('success', "Pembayaran {$payment->no_payment} sebesar ".rupiah($payment->amount).' berhasil dicatat.');
    }

    public function receipt(Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        $invoice->load(['patient', 'visit.polyclinic', 'visit.doctor.user', 'items', 'payments.cashier']);

        $pdf = Pdf::loadView('cashier.receipt', [
            'invoice' => $invoice,
            'clinic' => setting(),
        ])->setPaper('a5');

        return $pdf->download("kuitansi-{$invoice->no_invoice}.pdf");
    }
}