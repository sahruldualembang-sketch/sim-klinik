<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Resep {{ $prescription->no_resep }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #14172b; background: #f4f5fa; margin: 0; padding: 24px 16px; }
        .card { max-width: 520px; margin: 0 auto; background: #fff; border: 1px solid #e6e8f0; border-radius: 16px; padding: 28px; }
        .badge { display: inline-block; background: #e7f7ee; color: #15803d; font-weight: 700; font-size: 13px; padding: 6px 12px; border-radius: 999px; }
        .badge-danger { background: #fee2e2; color: #b91c1c; }
        h1 { font-size: 20px; margin: 14px 0 4px; }
        .sub { color: #6b7088; font-size: 13px; margin: 0 0 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px 0; border-top: 1px solid #eceef5; vertical-align: top; }
        td:first-child { width: 140px; color: #6b7088; }
        td:last-child { font-weight: 600; }
        .foot { margin-top: 20px; font-size: 12px; color: #8b90a7; line-height: 1.6; text-align: center; }
    </style>
</head>
<body>
    <div class="card">
        @if ($prescription->status === 'batal')
            <span class="badge badge-danger">✕ Resep dibatalkan</span>
        @else
            <span class="badge">✓ Resep terverifikasi asli</span>
        @endif
        <h1>Resep {{ $prescription->no_resep }}</h1>
        <p class="sub">Resep ini diterbitkan oleh {{ setting('name', 'Klinik Sehat Nusantara') }}. URL bertanda tangan ini membuktikan keaslian resep.</p>

        <table>
            <tr><td>Nomor resep</td><td>{{ $prescription->no_resep }}</td></tr>
            <tr><td>Pasien</td><td>{{ $prescription->visit?->patient?->name }} ({{ $prescription->visit?->patient?->no_rm }})</td></tr>
            <tr><td>Dokter</td><td>{{ $prescription->doctor?->user?->name ?? 'Dokter' }}</td></tr>
            <tr><td>SIP dokter</td><td>{{ $prescription->doctor?->sip_number ?: '-' }}</td></tr>
            <tr><td>Poli</td><td>{{ $prescription->visit?->polyclinic?->name ?: '-' }}</td></tr>
            <tr><td>Tanggal resep</td><td>{{ $prescription->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}</td></tr>
            <tr><td>Status</td><td>{{ \App\Models\Prescription::$statusLabels[$prescription->status] ?? $prescription->status }}</td></tr>
            <tr><td>Iterasi</td><td>{{ $prescription->is_repeatable ? 'Boleh diulang ×'.$prescription->repeat_count : 'Tidak boleh diulang' }}</td></tr>
        </table>

        <p class="foot">Bila ada keraguan atas keaslian resep ini, hubungi klinik di {{ setting('phone', '') }}.</p>
    </div>
</body>
</html>
