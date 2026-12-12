<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $invoice->no_invoice }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #14172b; font-size: 9.5px; margin: 0; }
        .sheet { padding: 24px 28px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; }
        .header td { vertical-align: top; }
        .clinic { font-size: 14px; font-weight: bold; }
        .muted { color: #8b90a7; font-size: 8px; line-height: 1.5; }
        .title { text-align: right; font-size: 15px; font-weight: bold; color: #4f46e5; letter-spacing: 1px; }
        .meta { text-align: right; font-size: 8px; color: #8b90a7; }
        .row { width: 100%; margin-top: 12px; }
        .row td { vertical-align: top; }
        .label { font-size: 7px; text-transform: uppercase; letter-spacing: 1px; color: #8b90a7; }
        .name { font-size: 10.5px; font-weight: bold; margin-top: 2px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #f4f5fa; color: #6b7088; font-size: 7px; text-transform: uppercase; letter-spacing: .5px; padding: 5px 6px; text-align: left; }
        table.items td { padding: 6px; border-bottom: 1px solid #eceef5; }
        .right { text-align: right; }
        .totals { width: 230px; margin-left: auto; margin-top: 8px; }
        .totals td { padding: 4px 0; }
        .grand { border-top: 1px solid #d9dce8; font-size: 11px; font-weight: bold; color: #4f46e5; padding-top: 6px; }
        .stamp { margin-top: 14px; border: 2px solid #22c55e; color: #16a34a; display: inline-block; padding: 4px 14px; font-size: 11px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; transform: rotate(-3deg); }
        .stamp.unpaid { border-color: #f59e0b; color: #b45309; }
        .payments { margin-top: 12px; }
        .foot { margin-top: 18px; border-top: 1px solid #eceef5; padding-top: 6px; font-size: 7px; color: #a7abbe; text-align: center; }
    </style>
</head>
<body>
    <div class="sheet">
        <table class="header" style="width: 100%;">
            <tr>
                <td style="width: 60%;">
                    <div class="clinic">{{ $clinic->name ?? 'Klinik Sehat Nusantara' }}</div>
                    <div class="muted">{{ $clinic->address ?? '' }}</div>
                    <div class="muted">{{ $clinic->phone ?? '' }} · {{ $clinic->email ?? '' }}</div>
                    <div class="muted">SIP: {{ $clinic->sip_number ?? '-' }}</div>
                </td>
                <td style="width: 40%;">
                    <div class="title">KUITANSI</div>
                    <div class="meta">{{ $invoice->no_invoice }}</div>
                    <div class="meta">{{ $invoice->created_at->locale('id')->translatedFormat('j F Y, H:i') }}</div>
                </td>
            </tr>
        </table>

        <table class="row">
            <tr>
                <td style="width: 55%;">
                    <div class="label">Telah diterima dari</div>
                    <div class="name">{{ $invoice->patient->name }}</div>
                    <div class="muted">{{ $invoice->patient->no_rm }} · {{ $invoice->patient->phone ?: '-' }}</div>
                    <div class="muted">{{ $invoice->visit->polyclinic->name ?? '' }} · {{ $invoice->visit->doctor->user->name ?? '' }}</div>
                </td>
                <td style="width: 45%; text-align: right;">
                    <div class="label">Untuk pembayaran</div>
                    <div class="name">Layanan Klinik</div>
                    <div class="muted">Kunjungan {{ $invoice->visit->no_kunjungan }}</div>
                    <div class="muted">{{ $invoice->visit->visit_date->format('d/m/Y') }}</div>
                </td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr><th style="width: 55%;">Deskripsi</th><th class="right" style="width: 10%;">Qty</th><th class="right" style="width: 17%;">Harga</th><th class="right" style="width: 18%;">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td class="right">{{ $item->qty }}</td>
                        <td class="right">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td class="muted">Subtotal</td><td class="right">Rp {{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</td></tr>
            <tr><td class="muted">Diskon</td><td class="right">- Rp {{ number_format((float) $invoice->discount, 0, ',', '.') }}</td></tr>
            <tr><td class="grand">Grand total</td><td class="right grand">Rp {{ number_format((float) $invoice->grand_total, 0, ',', '.') }}</td></tr>
            <tr><td class="muted">Dibayar</td><td class="right">Rp {{ number_format((float) $invoice->paid_amount, 0, ',', '.') }}</td></tr>
            <tr><td class="muted"><strong>Sisa</strong></td><td class="right"><strong>Rp {{ number_format((float) $invoice->remaining, 0, ',', '.') }}</strong></td></tr>
        </table>

        <div class="stamp {{ $invoice->status === 'lunas' ? '' : 'unpaid' }}">{{ $invoice->status === 'lunas' ? 'Lunas' : 'Belum lunas' }}</div>

        @if ($invoice->payments->isNotEmpty())
            <div class="payments">
                <div class="label">Riwayat pembayaran</div>
                @foreach ($invoice->payments as $payment)
                    <div class="muted" style="font-size: 8.5px;">
                        {{ $payment->paid_at->format('d/m/Y H:i') }} · {{ \App\Models\Payment::$methods[$payment->method] ?? $payment->method }} · Rp {{ number_format((float) $payment->amount, 0, ',', '.') }} · {{ $payment->cashier->name ?? '' }}
                    </div>
                @endforeach
            </div>
        @endif

        <table style="width: 100%; margin-top: 22px;">
            <tr>
                <td class="muted" style="width: 55%;">
                    Catatan: kuitansi ini sah dan diterbitkan secara elektronik oleh SIM-Klinik.
                </td>
                <td style="width: 45%; text-align: center;">
                    <div class="muted">{{ $clinic->name ?? 'Klinik' }}, {{ $invoice->paid_at?->locale('id')->translatedFormat('j F Y') ?? $invoice->created_at->locale('id')->translatedFormat('j F Y') }}</div>
                    <div style="border-top: 1px solid #b9bdcc; margin-top: 30px; padding-top: 4px; font-weight: bold;">{{ $invoice->payments->first()?->cashier?->name ?? $invoice->creator?->name ?? 'Kasir' }}</div>
                    <div class="muted">Kasir</div>
                </td>
            </tr>
        </table>

        <div class="foot">Terima kasih atas kunjungan Anda. Semoga lekas sembuh.</div>
    </div>
</body>
</html>