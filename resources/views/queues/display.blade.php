@php
    $groups = $visits->groupBy('polyclinic_id');
    $calledData = $called ? [
        'id' => $called->id,
        'code' => $called->queue_code,
        'poly' => $called->polyclinic?->name,
        'doctor' => $called->doctor?->user?->name,
        'called_at' => $called->called_at?->toISOString(),
    ] : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Antrean — {{ setting('name', 'SIM-Klinik') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background: #0f1222; }
        .display-shell {
            background:
                radial-gradient(1200px 600px at 10% -10%, rgba(79, 70, 229, .35), transparent 60%),
                radial-gradient(900px 500px at 90% 110%, rgba(34, 197, 94, .16), transparent 60%),
                #0f1222;
        }
        @keyframes pulse-ring {
            0% { box-shadow: 0 0 0 0 rgba(79, 70, 229, .5); }
            70% { box-shadow: 0 0 0 18px rgba(79, 70, 229, 0); }
            100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0); }
        }
        .pulse-ring { animation: pulse-ring 2.4s infinite; }
    </style>
</head>
<body class="min-h-screen text-white">
    <div class="display-shell flex min-h-screen flex-col px-6 py-5 lg:px-10">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-primary-600 text-white shadow-primary">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z" />
                        <path d="M12 10.5v4M10 12.5h4" />
                    </svg>
                </span>
                <div>
                    <p class="text-[16px] font-extrabold tracking-[-0.02em]">{{ setting('name', 'Klinik Sehat Nusantara') }}</p>
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-white/35">Layar Antrean Ruang Tunggu</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1.5 text-right">
                <p id="clock" class="text-[30px] font-extrabold leading-none tracking-[-0.04em]">{{ now()->format('H:i') }}</p>
                <p id="date" class="mt-1 text-[10.5px] font-semibold text-white/40">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
            </div>
        </header>

        <main class="mt-6 grid flex-1 grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="lg:col-span-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-white/35">Sedang dipanggil</p>
                {{--
                    Kedua blok selalu dirender; salah satunya disembunyikan.
                    Layar tidak lagi memuat ulang halaman (reload menghapus izin
                    audio browser), jadi tampilan diperbarui di tempat tanpa
                    menyusun ulang HTML dari JavaScript.
                --}}
                @php $hasCalled = (bool) $called; @endphp

                <div id="called-card" data-visible="{{ $hasCalled ? '1' : '0' }}"
                     class="mt-3 overflow-hidden rounded-[28px] border border-primary-400/30 bg-primary-600/90 p-8 shadow-float lg:p-10 {{ $hasCalled ? '' : 'hidden' }}">
                    <div class="flex flex-wrap items-center justify-between gap-6">
                        <div>
                            <p id="called-poly" class="text-[15px] font-bold text-white/60">{{ $called?->polyclinic?->name }}</p>
                            <p id="called-code" class="mt-1 text-[76px] font-extrabold leading-none tracking-[-0.06em] lg:text-[110px]">{{ $called?->queue_code }}</p>
                            <p id="called-doctor" class="mt-2 text-[18px] font-bold text-white/85">{{ $called?->doctor?->user?->name }}</p>
                        </div>
                        <div class="pulse-ring grid h-[120px] w-[120px] place-items-center rounded-full bg-white/10 lg:h-[150px] lg:w-[150px]">
                            <div class="text-center">
                                <x-icon name="bell" class="mx-auto h-8 w-8 text-white" />
                                <p class="mt-2 text-[11px] font-extrabold uppercase tracking-widest text-white/70">Silakan masuk</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="called-empty" data-visible="{{ $hasCalled ? '0' : '1' }}"
                     class="mt-3 grid min-h-[240px] place-items-center rounded-[28px] border border-white/10 bg-white/[0.03] p-8 text-center {{ $hasCalled ? 'hidden' : '' }}">
                    <div>
                        <x-icon name="bell" class="mx-auto h-10 w-10 text-white/25" />
                        <p class="mt-3 text-[18px] font-bold text-white/60">Belum ada pasien dipanggil</p>
                        <p class="text-[11px] font-medium text-white/30">Antrean akan tampil otomatis setelah dipanggil petugas.</p>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Total aktif</p>
                        <p id="stat-total" class="mt-1 text-[24px] font-extrabold">{{ $visits->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Sedang dilayani</p>
                        <p id="stat-served" class="mt-1 text-[24px] font-extrabold">{{ $visits->whereIn('status', ['diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran'])->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Menunggu</p>
                        <p id="stat-waiting" class="mt-1 text-[24px] font-extrabold">{{ $visits->where('status', 'menunggu')->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Poli aktif</p>
                        <p id="stat-poly" class="mt-1 text-[24px] font-extrabold">{{ $groups->count() }}</p>
                    </div>
                </div>
            </section>

            <section class="rounded-[28px] border border-white/10 bg-white/[0.03] p-6">
                <div class="flex items-center justify-between">
                    <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-white/35">Daftar antrean</p>
                    <span class="flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-widest text-emerald-400">
                        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span> Live
                    </span>
                </div>

                <div class="mt-4 space-y-4" id="queue-groups">
                    @forelse ($groups as $polyVisits)
                        @php $poly = $polyVisits->first()->polyclinic; @endphp
                        <div>
                            <div class="flex items-center justify-between">
                                <p class="flex items-center gap-2 text-[11.5px] font-extrabold text-white/85">
                                    <span class="h-2 w-2 rounded-full" style="background: {{ $poly?->color ?? '#4f46e5' }}"></span>
                                    {{ $poly?->name }}
                                </p>
                                <span class="text-[9px] font-bold uppercase tracking-widest text-white/30">{{ $polyVisits->count() }} antrean</span>
                            </div>
                            <div class="mt-2 grid grid-cols-5 gap-1.5">
                                @foreach ($polyVisits->take(10) as $visit)
                                    <span @class([
                                        'grid h-10 place-items-center rounded-lg text-[11px] font-extrabold',
                                        'bg-primary-600 text-white' => $called && $visit->id === $called->id,
                                        'bg-white/10 text-white/70' => ! $called || $visit->id !== $called->id,
                                    ])>{{ $visit->queue_code }}</span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="py-10 text-center text-[12px] font-medium text-white/30">Belum ada antrean aktif hari ini.</p>
                    @endforelse
                </div>

                <div class="mt-6 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3">
                    <p class="text-[9.5px] font-medium leading-relaxed text-white/35">
                        Mohon menunggu hingga nomor antrean Anda dipanggil. Layar diperbarui otomatis setiap beberapa detik.
                    </p>
                </div>
            </section>
        </main>

        <footer class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-4 text-[9.5px] font-semibold uppercase tracking-widest text-white/25">
            <span>{{ setting('address', '') }}</span>
            <span>{{ setting('phone', '') }}</span>
        </footer>
    </div>

    {{--
        Layar antrean mengikuti pengaturan suara dari Pengaturan Klinik
        (announce_sound_enabled & announce_template), tanpa tombol tambahan
        di layar.
    --}}
    @include('partials.announce-script')
    <script>
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
        updateClock();
        setInterval(updateClock, 1000);

        // Data diambil lewat fetch lalu tampilan diperbarui di tempat.
        // Halaman tidak perlu dimuat ulang untuk memperbarui nomor.
        const DATA_URL = @json(route('queues.display.data'));
        let called = @json($calledData);
        let lastCallKey = called ? (called.id + '|' + (called.called_at || '')) : null;

        // Kedua blok (kartu panggilan & keadaan kosong) sudah dirender server,
        // jadi di sini cukup menyalakan yang sesuai dan mengganti teksnya.
        // Markup tidak disusun ulang dari JavaScript.
        function renderCalled(c) {
            const card = document.getElementById('called-card');
            const empty = document.getElementById('called-empty');
            if (!card || !empty) return;

            if (!c) {
                card.classList.add('hidden');
                empty.classList.remove('hidden');
                return;
            }

            // textContent, bukan innerHTML: nama poli/dokter berasal dari
            // database dan tidak boleh diinterpretasikan sebagai HTML.
            setText('called-poly', c.poly || '');
            setText('called-code', c.code || '');
            setText('called-doctor', c.doctor || '');
            empty.classList.add('hidden');
            card.classList.remove('hidden');
        }

        function setText(id, value) {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        }

        // Daftar antrean per poli. Dibangun ulang memakai DOM API (bukan
        // innerHTML) supaya nama poli dari database tidak bisa menyuntik HTML.
        //
        // Hanya dibangun ulang bila datanya benar-benar berubah; kalau tidak,
        // daftar akan berkedip setiap 5 detik di layar TV.
        let lastGroupsKey = null;

        function renderGroups(groups, calledVisit) {
            const host = document.getElementById('queue-groups');
            if (!host) return;

            const key = JSON.stringify([groups, calledVisit ? calledVisit.id : null]);
            if (key === lastGroupsKey) return;
            lastGroupsKey = key;

            host.textContent = '';

            if (!groups || !groups.length) {
                const p = document.createElement('p');
                p.className = 'py-10 text-center text-[12px] font-medium text-white/30';
                p.textContent = 'Belum ada antrean aktif hari ini.';
                host.appendChild(p);
                return;
            }

            groups.forEach(function (g) {
                const wrap = document.createElement('div');

                const head = document.createElement('div');
                head.className = 'flex items-center justify-between';

                const label = document.createElement('p');
                label.className = 'flex items-center gap-2 text-[11.5px] font-extrabold text-white/85';

                const dot = document.createElement('span');
                dot.className = 'h-2 w-2 rounded-full';
                dot.style.background = g.color || '#4f46e5';

                label.appendChild(dot);
                label.appendChild(document.createTextNode(g.poly || ''));

                const count = document.createElement('span');
                count.className = 'text-[9px] font-bold uppercase tracking-widest text-white/30';
                count.textContent = g.count + ' antrean';

                head.appendChild(label);
                head.appendChild(count);

                const grid = document.createElement('div');
                grid.className = 'mt-2 grid grid-cols-5 gap-1.5';

                (g.codes || []).forEach(function (code, i) {
                    const id = (g.ids || [])[i];
                    const chip = document.createElement('span');
                    const isCalled = calledVisit && calledVisit.id === id;
                    chip.className = 'grid h-10 place-items-center rounded-lg text-[11px] font-extrabold ' +
                        (isCalled ? 'bg-primary-600 text-white' : 'bg-white/10 text-white/70');
                    chip.textContent = code;
                    grid.appendChild(chip);
                });

                wrap.appendChild(head);
                wrap.appendChild(grid);
                host.appendChild(wrap);
            });
        }

        function setStat(id, value) {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        }

        async function refreshData() {
            try {
                const res = await fetch(DATA_URL, { cache: 'no-store', headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();

                called = data.called;
                const nextCallKey = called ? (called.id + '|' + (called.called_at || '')) : null;

                if (nextCallKey && nextCallKey !== lastCallKey && data.announce_sound_enabled && called.announcement) {
                    if (typeof window.simKlinikAnnounce === 'function') {
                        window.simKlinikAnnounce(called.announcement);
                    }
                }
                lastCallKey = nextCallKey;

                renderCalled(called);
                renderGroups(data.groups, called);
                setStat('stat-total', data.stats.total);
                setStat('stat-served', data.stats.served ?? data.stats.called);
                setStat('stat-waiting', data.stats.waiting);
                setStat('stat-poly', data.stats.polyclinics);
            } catch (e) { /* jaringan putus sementara; coba lagi nanti */ }
        }

        setInterval(refreshData, 5000);
    </script>
</body>
</html>