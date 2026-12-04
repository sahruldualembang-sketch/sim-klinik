<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ $title }} · SIM-Klinik</title>
    <style>
        @font-face {
            font-family: 'Plus Jakarta Sans';
            font-style: normal;
            font-weight: 200 800;
            font-display: swap;
            src: url('/fonts/plus-jakarta-sans-400.woff2') format('woff2');
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #e9ecf4;
            color: #14172b;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        .card {
            width: 100%;
            max-width: 560px;
            background: #fff;
            border: 1px solid #eceef5;
            border-radius: 28px;
            padding: 40px;
            box-shadow: 0 30px 80px -30px rgba(20, 23, 43, .35);
            text-align: center;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #14172b;
        }
        .brand-icon {
            display: grid;
            place-items: center;
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: #4f46e5;
            box-shadow: 0 12px 24px -10px rgba(79, 70, 229, .55);
        }
        .brand-name { font-size: 15px; font-weight: 800; letter-spacing: -.03em; }
        .brand-sub { display: block; font-size: 8px; font-weight: 700; letter-spacing: .16em; color: #a7abbe; text-transform: uppercase; }
        .code {
            margin-top: 36px;
            font-size: 76px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.06em;
            color: #4f46e5;
        }
        h1 { margin: 14px 0 8px; font-size: 24px; letter-spacing: -.03em; }
        p { margin: 0 auto; max-width: 420px; font-size: 12.5px; line-height: 1.7; color: #8b90a7; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 26px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 11.5px;
            font-weight: 700;
            text-decoration: none;
            transition: background .15s;
        }
        .btn-primary { background: #4f46e5; color: #fff; box-shadow: 0 12px 24px -10px rgba(79, 70, 229, .55); }
        .btn-primary:hover { background: #4338ca; }
        .btn-secondary { background: #fff; color: #14172b; border: 1px solid #eceef5; }
        .btn-secondary:hover { border-color: #c7cbff; color: #4f46e5; }
        .footer { margin-top: 26px; font-size: 9.5px; color: #a7abbe; }
    </style>
</head>
<body>
    <div class="card">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            <span class="brand-icon">
                <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z" />
                    <path d="M12 10.5v4M10 12.5h4" />
                </svg>
            </span>
            <span style="text-align:left">
                <span class="brand-name">{{ setting('name', 'SIM-Klinik') }}</span>
                <span class="brand-sub">Clinic Management</span>
            </span>
        </a>

        <div class="code">{{ $code }}</div>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>

        <div class="actions">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary">Kembali ke dashboard</a>
                <a href="{{ route('queues.display') }}" class="btn btn-secondary">Layar antrean</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Masuk ke aplikasi</a>
            @endauth
        </div>

        <div class="footer">SIM-Klinik · Sistem Informasi Manajemen Klinik</div>
    </div>
</body>
</html>