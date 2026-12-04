<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4f46e5">
    <title>{{ config('app.name', 'SIM-Klinik') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas">
    <div class="flex min-h-screen items-center justify-center px-3 py-4 sm:px-5">
        <div class="grid w-full max-w-[1120px] overflow-hidden rounded-[30px] border border-line bg-white shadow-float lg:grid-cols-[1.05fr_1fr]">
            <!-- Brand panel -->
            <div class="relative hidden overflow-hidden bg-navy p-9 text-white lg:flex lg:flex-col">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-primary-600/30 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-20 h-80 w-80 rounded-full bg-primary-500/20 blur-3xl"></div>

                <a href="{{ url('/') }}" class="relative flex items-center gap-2.5">
                    <span class="grid h-10 w-10 place-items-center rounded-[13px] bg-primary-600 text-white shadow-primary">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z" />
                            <path d="M12 10.5v4M10 12.5h4" />
                        </svg>
                    </span>
                    <span class="leading-tight">
                        <span class="block text-[15px] font-extrabold tracking-[-0.03em]">SIM-Klinik</span>
                        <span class="block text-[9px] font-bold uppercase tracking-[0.14em] text-white/40">Clinic Management</span>
                    </span>
                </a>

                <div class="relative mt-14">
                    <span class="badge bg-white/10 text-white/80">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Sistem Operasional Klinik
                    </span>
                    <h1 class="mt-5 max-w-[380px] text-[34px] font-extrabold leading-[1.15] tracking-[-0.04em]">
                        Satu platform untuk seluruh layanan klinik.
                    </h1>
                    <p class="mt-3 max-w-[360px] text-[12.5px] font-medium leading-relaxed text-white/55">
                        Pendaftaran, antrean, rekam medis elektronik, resep, kasir, hingga laporan — terintegrasi dan aman.
                    </p>
                </div>

                <!-- Abstract analytics illustration -->
                <div class="relative mt-9 rounded-2xl border border-white/10 bg-white/[0.04] p-4 backdrop-blur">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[9px] font-bold uppercase tracking-[0.14em] text-white/35">Kunjungan minggu ini</p>
                            <p class="mt-1 text-[26px] font-extrabold tracking-[-0.04em]">184</p>
                        </div>
                        <span class="badge bg-emerald-400/15 text-emerald-300">
                            <x-icon name="arrow-up-right" class="h-2.5 w-2.5" /> 12,4%
                        </span>
                    </div>
                    <div class="mt-4 flex h-20 items-end gap-2">
                        @foreach ([38, 55, 42, 72, 48, 88, 64] as $i => $h)
                            <div class="flex-1 rounded-t-md {{ $i === 5 ? 'bg-primary-500' : 'bg-white/20' }}" style="height: {{ $h }}%"></div>
                        @endforeach
                    </div>
                    <div class="mt-2 flex justify-between text-[8px] font-bold uppercase tracking-wider text-white/25">
                        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
                    </div>
                </div>

                <div class="relative mt-auto flex items-center gap-5 pt-8 text-[10px] font-semibold text-white/35">
                    <span class="flex items-center gap-1.5"><x-icon name="shield" class="h-3.5 w-3.5" /> RBAC & Audit Trail</span>
                    <span class="flex items-center gap-1.5"><x-icon name="lock" class="h-3.5 w-3.5" /> Data Pasien Terlindungi</span>
                </div>
            </div>

            <!-- Form panel -->
            <div class="flex flex-col justify-center p-6 sm:p-10 lg:p-12">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>