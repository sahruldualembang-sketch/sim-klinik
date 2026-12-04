<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ ucfirst($type) }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #14172b; font-size: 8.5px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 8px; }
        .header td { vertical-align: top; }
        .clinic { font-size: 14px; font-weight: bold; }
        .muted { color: #8b90a7; font-size: 7.5px; line-height: 1.5; }
        .title { text-align: right; font-size: 14px; font-weight: bold; color: #4f46e5; }
        .meta { text-align: right; font-size: 7.5px; color: #8b90a7; }
        .summary { width: 100%; margin-top: 10px; }
        .summary td { width: 25%; padding: 6px; background: #f7f8fc; border: 1px solid #ffffff; }
        .summary .label { font-size: 6.5px; text-transform: uppercase; letter-spacing: .5px; color: #8b90a7; }
        .summary .value { font-size: 11px; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #4f46e5; color: #ffffff; font-size: 7px; text-transform: uppercase; padding: 5px; text-align: left; }
        table.data td { padding: 4.5px 5px; border-bottom: 1px solid #eceef5; font-size: 7.8px; }
        .right { text-align: right; }
        .center { text-align: center; }
        .foot { margin-top: 12px; border-top: 1px solid #eceef5; padding-top: 5px; font-size: 6.5px; color: #a7abbe; }
    </style>
</head>
<body>
    <table class="header" style="width: 100%;">
        <tr>
            <td style="width: 60%;">
                <div class="clinic">{{ $clinic->name ?? 'Klinik Sehat Nusantara' }}</div>
                <div class="muted">{{ $clinic->address ?? '' }}</div>
                <div class="muted">{{ $clinic->phone ?? '' }} · {{ $clinic->email ?? '' }}</div>
                <div class="muted">SIP: {{ $clinic->sip_number ?? '-' }}</div>
            </td>
            <td style="width: 40%;">
                <div class="title">LAPORAN {{ strtoupper(['visits' => 'KUNJUNGAN', 'revenue' => 'PENDAPATAN', 'services' => 'LAYANAN'][$type] ?? 'OPERASIONAL') }}</div>
                <div class="meta">{{ $from->locale('id')->translatedFormat('j F Y') }} – {{ $to->locale('id')->translatedFormat('j F Y') }}</div>
                <div class="meta">Dicetak {{ now()->locale('id')->translatedFormat('j F Y, H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td><div class="label">Total Kunjungan</div><div class="value">{{ $summary['visits'] }}</div></td>
            <td><div class="label">Pendapatan</div><div class="value">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</div></td>
            <td><div class="label">Tagihan Terbit</div><div class="value">Rp {{ number_format($summary['invoice_total'], 0, ',', '.') }}</div></td>
            <td><div class="label">Sisa Tagihan</div><div class="value">Rp {{ number_format($summary['outstanding'], 0, ',', '.') }}</div></td>
        </tr>
        <tr>
            <td><div class="label">Selesai</div><div class="value">{{ $summary['completed'] }} ({{ $summary['completion_rate'] }}%)</div></td>
            <td><div class="label">Batal</div><div class="value">{{ $summary['cancelled'] }}</div></td>
            <td><div class="label">Pasien Baru</div><div class="value">{{ $summary['new_patients'] }}</div></td>
            <td><div class="label">Tagihan Lunas</div><div class="value">{{ $summary['paid_invoices'] }}</div></td>
        </tr>
    </table>

    @if ($type === 'revenue')
        <table class="data">
            <thead><tr><th>Tanggal</th><th class="center">Kunjungan</th><th class="right">Pendapatan</th></tr></thead>
            <tbody>
                @foreach ($daily as $day)
                    <tr><td>{{ $day['label'] }}</td><td class="center">{{ $day['visits'] }}</td><td class="right">Rp {{ number_format($day['revenue'], 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($type === 'services')
        <table class="data">
            <thead><tr><th>Layanan / Tindakan</th><th>Kategori</th><th class="center">Qty</th><th class="right">Pendapatan</th></tr></thead>
            <tbody>
                @foreach ($services as $service)
                    <tr><td>{{ $service['name'] }}</td><td>{{ ucfirst($service['category']) }}</td><td class="center">{{ $service['qty'] }}</td><td class="right">Rp {{ number_format($service['revenue'], 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table class="data">
            <thead>
                <tr><th>No. Kunjungan</th><th>Tanggal</th><th>Pasien</th><th>Poli</th><th>Dokter</th><th>Status</th><th class="right">Tagihan</th><th class="right">Dibayar</th></tr>
            </thead>
            <tbody>
                @foreach ($visits->take(300) as $visit)
                    <tr>
                        <td>{{ $visit->no_kunjungan }}</td>
                        <td>{{ $visit->visit_date?->format('d/m/Y') }}</td>
                        <td>{{ $visit->patient?->name }} ({{ $visit->patient?->no_rm }})</td>
                        <td>{{ $visit->polyclinic?->name }}</td>
                        <td>{{ $visit->doctor?->user?->name }}</td>
                        <td>{{ $visit->status_label }}</td>
                        <td class="right">{{ $visit->invoice ? number_format((float) $visit->invoice->grand_total, 0, ',', '.') : '-' }}</td>
                        <td class="right">{{ $visit->invoice ? number_format((float) $visit->invoice->paid_amount, 0, ',', '.') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($visits->count() > 300)
            <div class="foot">Menampilkan 300 dari {{ $visits->count() }} kunjungan. Gunakan ekspor Excel untuk data lengkap.</div>
        @endif
    @endif

    <div class="foot">
        Laporan dihasilkan SIM-Klinik. Filter:
        {{ $filters['polyclinic_id'] ? 'Poli ID '.$filters['polyclinic_id'] : 'Semua poli' }} ·
        {{ $filters['doctor_id'] ? 'Dokter ID '.$filters['doctor_id'] : 'Semua dokter' }}.
        Data bersifat rahasia dan hanya untuk keperluan operasional klinik.
    </div>
</body>
</html>