<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Keterangan {{ $number }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #14172b; font-size: 11px; margin: 0; }
        .sheet { padding: 36px 44px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; text-align: center; }
        .clinic { font-size: 16px; font-weight: bold; }
        .muted { color: #8b90a7; font-size: 9px; line-height: 1.5; }
        .title { margin-top: 22px; font-size: 15px; font-weight: bold; text-align: center; letter-spacing: 1px; }
        .number { text-align: center; font-size: 10px; color: #8b90a7; margin-top: 2px; }
        .body { margin-top: 22px; line-height: 1.7; }
        .body p { margin: 0 0 10px; }
        table.data { width: 100%; margin: 6px 0 12px; }
        table.data td { padding: 2px 0; vertical-align: top; }
        table.data td:first-child { width: 170px; }
        .signature { margin-top: 44px; width: 230px; margin-left: auto; text-align: center; }
        .signature .line { border-top: 1px solid #b9bdcc; margin-top: 52px; padding-top: 5px; font-weight: bold; }
        .foot { margin-top: 30px; border-top: 1px solid #eceef5; padding-top: 6px; font-size: 8px; color: #a7abbe; text-align: center; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="header">
            <div class="clinic">{{ $clinic->name ?? 'Klinik Sehat Nusantara' }}</div>
            <div class="muted">{{ $clinic->address ?? '' }}</div>
            <div class="muted">{{ $clinic->phone ?? '' }} · {{ $clinic->email ?? '' }}</div>
            <div class="muted">SIP: {{ $clinic->sip_number ?? '-' }}</div>
        </div>

        <div class="title">{{ $type === 'sehat' ? 'SURAT KETERANGAN SEHAT' : 'SURAT KETERANGAN SAKIT' }}</div>
        <div class="number">Nomor: {{ $number }}</div>

        <div class="body">
            <p>Yang bertanda tangan di bawah ini, dokter di {{ $clinic->name ?? 'klinik' }}, menerangkan bahwa:</p>

            <table class="data">
                <tr><td>Nama pasien</td><td>: <strong>{{ $visit->patient->name }}</strong></td></tr>
                <tr><td>No. RM</td><td>: {{ $visit->patient->no_rm }}</td></tr>
                <tr><td>Usia / Jenis kelamin</td><td>: {{ $visit->patient->age }} tahun / {{ $visit->patient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
                <tr><td>Alamat</td><td>: {{ $visit->patient->address ?: '-' }}</td></tr>
                <tr><td>Tanggal pemeriksaan</td><td>: {{ $visit->visit_date?->locale('id')->translatedFormat('j F Y') }}</td></tr>
                @if ($record?->diagnosis)
                    <tr><td>Diagnosis</td><td>: {{ $record->diagnosis }}</td></tr>
                @endif
            </table>

            @if ($type === 'sehat')
                <p>Berdasarkan hasil pemeriksaan pada tanggal tersebut, pasien tersebut di atas dinyatakan <strong>dalam keadaan sehat</strong> dan dapat melakukan aktivitas seperti biasa.</p>
            @else
                <p>Berdasarkan hasil pemeriksaan pada tanggal tersebut, pasien tersebut di atas dinyatakan <strong>sakit</strong> dan perlu beristirahat selama <strong>{{ $restDays }} hari</strong>, terhitung sejak {{ $visit->visit_date?->locale('id')->translatedFormat('j F Y') }} sampai dengan {{ $visit->visit_date?->copy()->addDays($restDays - 1)->locale('id')->translatedFormat('j F Y') }}.</p>
            @endif

            <p>Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>
        </div>

        <div class="signature">
            <div class="muted">{{ $clinic->name ?? 'Klinik' }}, {{ now()->locale('id')->translatedFormat('j F Y') }}</div>
            <div class="muted">Dokter pemeriksa</div>
            <div class="line">{{ $visit->doctor->user->name ?? 'Dokter' }}</div>
            <div class="muted">{{ $visit->doctor->sip_number ?? '' }}</div>
        </div>

        <div class="foot">Dokumen ini dihasilkan oleh SIM-Klinik. Surat keterangan ini hanya berlaku untuk pasien tersebut di atas.</div>
    </div>
</body>
</html>
