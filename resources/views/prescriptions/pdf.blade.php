<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Resep {{ $prescription->no_resep }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; color: #14172b; font-size: 10px; margin: 0; }
        .sheet { padding: 26px 30px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; }
        .header td { vertical-align: top; }
        .clinic { font-size: 15px; font-weight: bold; color: #14172b; }
        .muted { color: #8b90a7; font-size: 8.5px; line-height: 1.5; }
        .title { font-size: 16px; font-weight: bold; color: #4f46e5; text-align: right; letter-spacing: 1px; }
        .meta { text-align: right; font-size: 8.5px; color: #8b90a7; }
        .section { margin-top: 16px; }
        .label { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #8b90a7; margin-bottom: 3px; }
        .name { font-size: 11px; font-weight: bold; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { background: #f4f5fa; color: #6b7088; font-size: 7.5px; text-transform: uppercase; letter-spacing: .5px; padding: 6px 7px; text-align: left; border-bottom: 1px solid #eceef5; }
        table.items td { padding: 7px; border-bottom: 1px solid #eceef5; vertical-align: top; }
        .right { text-align: right; }
        .box { background: #fafbfe; border: 1px solid #eceef5; border-radius: 8px; padding: 8px 10px; margin-top: 10px; }
        .signature { margin-top: 38px; width: 210px; margin-left: auto; text-align: center; }
        .signature .line { border-top: 1px solid #b9bdcc; margin-top: 36px; padding-top: 5px; font-weight: bold; }
        .foot { margin-top: 18px; border-top: 1px solid #eceef5; padding-top: 6px; font-size: 7.5px; color: #a7abbe; text-align: center; }
    </style>
</head>
<body>
    <div class="sheet">
        <table style="width: 100%;" class="header">
            <tr>
                <td style="width: 60%;">
                    <div class="clinic">{{ $clinic->name ?? 'Klinik Sehat Nusantara' }}</div>
                    <div class="muted">{{ $clinic->address ?? '' }}</div>
                    <div class="muted">{{ $clinic->phone ?? '' }} · {{ $clinic->email ?? '' }}</div>
                    <div class="muted">SIP: {{ $clinic->sip_number ?? '-' }}</div>
                </td>
                <td style="width: 40%;">
                    <div class="title">RESEP OBAT</div>
                    <div class="meta">{{ $prescription->no_resep }}</div>
                    <div class="meta">{{ $prescription->created_at->locale('id')->translatedFormat('j F Y, H:i') }}</div>
                </td>
            </tr>
        </table>

        <table style="width: 100%; margin-top: 14px;">
            <tr>
                <td style="width: 55%;">
                    <div class="label">Pasien</div>
                    <div class="name">{{ $prescription->visit->patient->name }}</div>
                    <div class="muted">{{ $prescription->visit->patient->no_rm }} · {{ $prescription->visit->patient->age }} tahun · {{ $prescription->visit->patient->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                    <div class="muted">{{ $prescription->visit->patient->phone ?: '-' }}</div>
                </td>
                <td style="width: 45%; text-align: right;">
                    <div class="label">Dokter penulis</div>
                    <div class="name">{{ $prescription->doctor->user->name ?? 'Dokter' }}</div>
                    <div class="muted">{{ $prescription->doctor->specialization ?? '' }}</div>
                    <div class="muted">{{ $prescription->visit->polyclinic->name ?? '' }}</div>
                </td>
            </tr>
        </table>

        <div class="section">
            <div class="label">R/ Daftar obat</div>
            <table class="items">
                <thead>
                    <tr>
                        <th style="width: 6%;">No</th>
                        <th style="width: 36%;">Nama obat</th>
                        <th style="width: 18%;">Dosis</th>
                        <th style="width: 28%;">Aturan pakai</th>
                        <th style="width: 12%;" class="right">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($prescription->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><strong>{{ $item->medicine_name }}</strong>@if($item->notes)<div class="muted">{{ $item->notes }}</div>@endif</td>
                            <td>{{ $item->dosage ?: '-' }}</td>
                            <td>{{ $item->usage_rule ?: '-' }}</td>
                            <td class="right"><strong>{{ $item->quantity }} {{ $item->unit }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($prescription->notes)
            <div class="box">
                <div class="label">Catatan</div>
                <div>{{ $prescription->notes }}</div>
            </div>
        @endif

        <div class="box">
            <div class="label">Iterasi</div>
            <div>{{ $prescription->is_repeatable ? 'Boleh diulang ×'.$prescription->repeat_count : 'Tidak boleh diulang' }}</div>
        </div>

        @if (! empty($qrCode ?? null))
            <table style="width: 100%; margin-top: 16px;">
                <tr>
                    <td style="width: 120px;">
                        <img src="data:{{ $qrMime ?? 'image/png' }};base64,{{ $qrCode }}" style="width: 120px; height: 120px;" alt="QR verifikasi resep">
                    </td>
                    <td style="vertical-align: middle; padding-left: 12px;">
                        <div style="font-size: 10px; font-weight: bold;">Verifikasi keaslian resep</div>
                        <div class="muted" style="margin-top: 3px;">Pindai untuk verifikasi keaslian resep.</div>
                        <div class="muted">Apotek dapat memindai kode ini untuk memastikan resep ini diterbitkan oleh klinik.</div>
                    </td>
                </tr>
            </table>
        @endif

        <div class="signature">
            <div class="muted">{{ $clinic->name ?? 'Klinik' }}, {{ $prescription->created_at->locale('id')->translatedFormat('j F Y') }}</div>
            <div class="line">{{ $prescription->doctor->user->name ?? 'Dokter' }}</div>
            <div class="muted">{{ $prescription->doctor->sip_number ?? '' }}</div>
        </div>

        <div class="foot">Dokumen ini dihasilkan oleh SIM-Klinik. Resep hanya berlaku untuk pasien tersebut di atas.</div>
    </div>
</body>
</html>