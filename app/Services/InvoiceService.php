<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceService
{
    public function __construct(protected DocumentNumberService $numbers) {}

    /**
     * Buat (atau sinkronkan) tagihan dari kunjungan: konsultasi + seluruh tindakan.
     */
    public function generateForVisit(Visit $visit, ?User $user = null, float $discount = 0): Invoice
    {
        return DB::transaction(function () use ($visit, $user, $discount) {
            $invoice = Invoice::query()->firstOrCreate(
                ['visit_id' => $visit->id],
                [
                    'no_invoice' => $this->numbers->invoiceNumber($visit->visit_date?->toDateString()),
                    'patient_id' => $visit->patient_id,
                    'created_by' => $user?->id,
                    'status' => 'belum_bayar',
                ]
            );

            $consultation = Service::query()
                ->where('code', 'KONS-'.$visit->polyclinic?->code)
                ->where('is_active', true)
                ->first()
                ?? Service::query()->where('category', 'konsultasi')->where('is_active', true)->first();

            if ($consultation && ! $invoice->items()->where('item_type', 'consultation')->exists()) {
                $this->addItem($invoice, 'consultation', $consultation->id, $consultation->name, 1, (float) $consultation->price);
            }

            foreach ($visit->procedures()->with('service')->get() as $procedure) {
                if ($procedure->service && ! $invoice->items()->where('item_type', 'procedure')->where('reference_id', $procedure->id)->exists()) {
                    $this->addItem(
                        $invoice,
                        'procedure',
                        $procedure->id,
                        $procedure->service->name,
                        $procedure->qty,
                        (float) $procedure->unit_price
                    );
                }
            }

            if ($discount > 0) {
                $invoice->discount = min($discount, (float) $invoice->items()->sum('subtotal'));
            }

            return $this->recalculate($invoice);
        });
    }

    public function addItem(Invoice $invoice, string $type, ?int $referenceId, string $description, int $qty, float $unitPrice): InvoiceItem
    {
        return $invoice->items()->create([
            'item_type' => $type,
            'reference_id' => $referenceId,
            'description' => $description,
            'qty' => max(1, $qty),
            'unit_price' => $unitPrice,
            'subtotal' => max(1, $qty) * $unitPrice,
        ]);
    }

    public function recalculate(Invoice $invoice): Invoice
    {
        $subtotal = (float) $invoice->items()->sum('subtotal');
        $discount = min((float) $invoice->discount, $subtotal);
        $grand = max(0, $subtotal - $discount);
        $paid = (float) $invoice->payments()->sum('amount');

        $status = match (true) {
            $paid <= 0 => 'belum_bayar',
            $paid + 0.01 >= $grand => 'lunas',
            default => 'sebagian',
        };

        $invoice->forceFill([
            'subtotal' => $subtotal,
            'discount' => $discount,
            'grand_total' => $grand,
            'paid_amount' => $paid,
            'status' => $status,
            'paid_at' => $status === 'lunas' ? ($invoice->paid_at ?? now()) : null,
        ])->save();

        return $invoice->refresh();
    }

    public function recordPayment(Invoice $invoice, array $data, User $cashier): Payment
    {
        if ($invoice->status === 'lunas') {
            throw new RuntimeException('Tagihan ini sudah lunas.');
        }

        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException('Nominal pembayaran harus lebih besar dari nol.');
        }

        if ($amount > $invoice->remaining + 0.01) {
            throw new RuntimeException('Nominal pembayaran melebihi sisa tagihan.');
        }

        return DB::transaction(function () use ($invoice, $data, $cashier, $amount) {
            $payment = $invoice->payments()->create([
                'no_payment' => $this->numbers->paymentNumber(),
                'method' => $data['method'],
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'cashier_id' => $cashier->id,
                'paid_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice = $this->recalculate($invoice);

            if ($invoice->status === 'lunas') {
                $invoice->visit?->forceFill([
                    'status' => Visit::STATUS_SELESAI,
                    'finished_at' => now(),
                ])->save();
            }

            activity('pembayaran')
                ->performedOn($invoice)
                ->causedBy($cashier)
                ->withProperties([
                    'no_payment' => $payment->no_payment,
                    'amount' => $amount,
                    'method' => $data['method'],
                ])
                ->log('Pembayaran diterima');

            return $payment;
        });
    }
}