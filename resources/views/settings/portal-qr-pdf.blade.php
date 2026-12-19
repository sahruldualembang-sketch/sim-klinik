<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>QR Pendaftaran Online — {{ $clinic->name }}</title>
    <style>
        @page { margin: 28px; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 0;
            text-align: center;
        }
        .poster {
            border: 3px solid #4f46e5;
            border-radius: 18px;
            padding: 36px 32px;
        }
        .clinic-name {
            font-size: 22px;
            font-weight: bold;
            color: #1e1b4b;
            margin: 0;
        }
        .clinic-meta {
            font-size: 11px;
            color: #475569;
            margin-top: 6px;
        }
        .badge {
            display: inline-block;
            margin-top: 24px;
            padding: 7px 18px;
            border-radius: 999px;
            background: #eef2ff;
            color: #4338ca;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        h1 {
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
            margin: 14px 0 8px;
        }
        .subtitle {
            font-size: 13px;
            color: #475569;
            line-height: 1.5;
            max-width: 440px;
            margin: 0 auto 24px;
        }
        .qr-frame {
            display: inline-block;
            padding: 20px;
            border: 2px solid #cbd5e1;
            border-radius: 16px;
            background: #ffffff;
        }
        .qr-frame img {
            width: 260px;
            height: 260px;
            display: block;
        }
        .steps {
            margin: 28px auto 0;
            width: 100%;
            max-width: 460px;
            border-collapse: collapse;
            text-align: left;
        }
        .steps td {
            padding: 8px 10px;
            font-size: 12px;
            color: #334155;
            vertical-align: top;
            border-bottom: 1px solid #e2e8f0;
        }
        .steps tr:last-child td {
            border-bottom: none;
        }
        .step-num {
            width: 28px;
            font-weight: bold;
            color: #4f46e5;
        }
        .url-box {
            margin-top: 24px;
            padding: 12px 16px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 11px;
            color: #475569;
            word-break: break-all;
        }
        .url-box strong {
            color: #0f172a;
            display: block;
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
    <div class="poster">
        <p class="clinic-name">{{ $clinic->name }}</p>
        @if ($clinic->address || $clinic->phone)
            <p class="clinic-meta">
                {{ $clinic->address }}@if ($clinic->address && $clinic->phone) · @endif{{ $clinic->phone }}
            </p>
        @endif

        <div class="badge">Layanan Mandiri Pasien</div>
        <h1>PENDAFTARAN ONLINE</h1>
        <p class="subtitle">
            Scan QR Code di bawah ini menggunakan kamera HP Anda untuk mendaftar dan mengambil nomor antrean tanpa mengantre di loket.
        </p>

        <div class="qr-frame">
            <img src="data:{{ $qrMime }};base64,{{ $qrCode }}" alt="QR Code Pendaftaran Online">
        </div>

        <table class="steps">
            <tr>
                <td class="step-num">1.</td>
                <td>Arahkan kamera HP atau pemindai QR ke gambar di atas.</td>
            </tr>
            <tr>
                <td class="step-num">2.</td>
                <td>Buka tautan yang muncul, lalu isi data pasien dan pilih poli tujuan.</td>
            </tr>
            <tr>
                <td class="step-num">3.</td>
                <td>Simpan atau unduh bukti nomor antrean Anda dan tunggu panggilan.</td>
            </tr>
        </table>

        <div class="url-box">
            <strong>Atau buka langsung di browser HP:</strong>
            {{ $portalUrl }}
        </div>
    </div>
</body>
</html>
