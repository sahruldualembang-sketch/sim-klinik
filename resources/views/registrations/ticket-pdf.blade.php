<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Karcis Antrean {{ $visit->queue_code }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #14172b; font-size: 10px; margin: 0; }
        .sheet { padding: 18px 20px; }
        .header { text-align: center; border-bottom: 1.5px dashed #cbd5e1; padding-bottom: 10px; }
        .clinic { font-size: 13px; font-weight: bold; color: #14172b; }
        .muted { color: #64748b; font-size: 8.5px; line-height: 1.45; }
        .ticket-box { margin: 14px 0; padding: 14px 10px; border: 1.5px solid #4f46e5; border-radius: 10px; background: #f8f9fd; text-align: center; }
        .ticket-label { font-size: 8px; font-weight: bold; text-transform: uppercase; letter-spacing: 1.2px; color: #64748b; }
        .ticket-code { font-size: 32px; font-weight: bold; color: #4338ca; margin: 4px 0 2px; letter-spacing: 1px; }
        table.info { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 9.5px; }
        table.info td { padding: 4px 0; vertical-align: top; border-bottom: 1px solid #f1f5f9; }
        table.info td:first-child { width: 38%; color: #64748b; }
        table.info td:last-child { text-align: right; font-weight: bold; color: #14172b; }
        .foot { margin-top: 14px; border-top: 1.5px dashed #cbd5e1; padding-top: 8px; text-align: center; font-size: 8px; color: #64748b; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="header">
            <div class="clinic">{{ $clinic->name ?? 'SIM-Klinik' }}</div>
            @if (! empty($clinic->address))
                <div class="muted">{{ $clinic->address }}</div>
            @endif
            @if (! empty($clinic->phone))
                <div class="muted">Telp: {{ $clinic->phone }}</div>
            @endif
        </div>

        <div class="ticket-box">
            <div class="ticket-label">{{ $isPortal ? 'Bukti Antrean Online' : 'Karcis Antrean Klinik' }}</div>
            <div class="ticket-code">{{ $visit->queue_code }}</div>
            <div class="muted">{{ $visit->polyclinic?->name ?? '-' }}</div>
        </div>

        <table class="info">
            <tr><td>Pasien</td><td>{{ $patientName }}</td></tr>
            @if (! $isPortal && $visit->patient?->no_rm)
                <tr><td>No. RM</td><td>{{ $visit->patient->no_rm }}</td></tr>
            @endif
            <tr><td>Dokter</td><td>{{ $visit->doctor?->user?->name ?? '-' }}</td></tr>
            <tr><td>Tanggal</td><td>{{ $visit->visit_date?->locale('id')->translatedFormat('j F Y') }}</td></tr>
            <tr><td>No. Kunjungan</td><td>{{ $visit->no_kunjungan }}</td></tr>
        </table>

        <div class="foot">
            Simpan karcis ini selama menunggu panggilan.<br>
            {{ $isPortal ? 'Tunjukkan bukti ini saat check-in di loket pendaftaran.' : 'Harap perhatikan layar antrean ruang tunggu.' }}
        </div>
    </div>
</body>
</html>
