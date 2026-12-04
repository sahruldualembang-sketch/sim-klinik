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
                <div class="flex items-center gap-1.5">
                    <button id="sound-toggle" type="button" onclick="setSound(!soundEnabled)"
                            class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white/70 transition hover:bg-white/10"
                            title="Aktifkan/nonaktifkan suara pengumuman">
                        <span id="sound-label">Aktifkan Suara</span>
                    </button>
                    <button id="sound-test" type="button" onclick="testSound()"
                            class="rounded-lg border border-emerald-400/30 bg-emerald-500/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-emerald-300 transition hover:bg-emerald-500/20"
                            title="Uji suara (beep + kalimat)">
                        Uji Suara
                    </button>
                </div>
                <p id="clock" class="text-[30px] font-extrabold leading-none tracking-[-0.04em]">{{ now()->format('H:i') }}</p>
                <p id="date" class="mt-1 text-[10.5px] font-semibold text-white/40">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
            </div>
        </header>

        <main class="mt-6 grid flex-1 grid-cols-1 gap-5 lg:grid-cols-3">
            <section class="lg:col-span-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-white/35">Sedang dipanggil</p>
                @if ($called)
                    <div class="mt-3 overflow-hidden rounded-[28px] border border-primary-400/30 bg-primary-600/90 p-8 shadow-float lg:p-10">
                        <div class="flex flex-wrap items-center justify-between gap-6">
                            <div>
                                <p class="text-[15px] font-bold text-white/60">{{ $called->polyclinic?->name }}</p>
                                <p class="mt-1 text-[76px] font-extrabold leading-none tracking-[-0.06em] lg:text-[110px]">{{ $called->queue_code }}</p>
                                <p class="mt-2 text-[18px] font-bold text-white/85">{{ $called->doctor?->user?->name }}</p>
                            </div>
                            <div class="pulse-ring grid h-[120px] w-[120px] place-items-center rounded-full bg-white/10 lg:h-[150px] lg:w-[150px]">
                                <div class="text-center">
                                    <x-icon name="bell" class="mx-auto h-8 w-8 text-white" />
                                    <p class="mt-2 text-[11px] font-extrabold uppercase tracking-widest text-white/70">Silakan masuk</p>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="mt-3 grid min-h-[240px] place-items-center rounded-[28px] border border-white/10 bg-white/[0.03] p-8 text-center">
                        <div>
                            <x-icon name="bell" class="mx-auto h-10 w-10 text-white/25" />
                            <p class="mt-3 text-[18px] font-bold text-white/60">Belum ada pasien dipanggil</p>
                            <p class="text-[11px] font-medium text-white/30">Antrean akan tampil otomatis setelah dipanggil petugas.</p>
                        </div>
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Total aktif</p>
                        <p class="mt-1 text-[24px] font-extrabold">{{ $visits->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Sedang dilayani</p>
                        <p class="mt-1 text-[24px] font-extrabold">{{ $visits->whereIn('status', ['diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran'])->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Menunggu</p>
                        <p class="mt-1 text-[24px] font-extrabold">{{ $visits->where('status', 'menunggu')->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/[0.03] px-4 py-3">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-white/30">Poli aktif</p>
                        <p class="mt-1 text-[24px] font-extrabold">{{ $groups->count() }}</p>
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

                <div class="mt-4 space-y-4">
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
                        Mohon menunggu hingga nomor antrean Anda dipanggil. Layar diperbarui otomatis setiap 20 detik.
                    </p>
                </div>
            </section>
        </main>

        <footer class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-4 text-[9.5px] font-semibold uppercase tracking-widest text-white/25">
            <span>{{ setting('address', '') }}</span>
            <span>{{ setting('phone', '') }}</span>
        </footer>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            document.getElementById('clock').textContent = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
        updateClock();
        setInterval(updateClock, 1000);
        setTimeout(() => window.location.reload(), 20000);

        // ---- Pengumuman suara (Web Speech API + beep) ----
        // Suara hanya berbunyi saat nomor yang dipanggil BERGANTI. Nomor
        // terakhir yang sudah diumumkan disimpan di localStorage supaya
        // tidak diumumkan ulang setelah halaman me-refresh (20 detik).
        const STORE_KEY = 'simKlinikLastAnnounced';
        const SOUND_KEY = 'simKlinikSound';
        const called = @json($calledData);

        let soundEnabled = localStorage.getItem(SOUND_KEY) === '1';
        let audioCtx = null;

        function currentKey(c) {
            return c ? (c.id + '|' + (c.called_at || '')) : null;
        }

        function unlockAudio() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') audioCtx.resume();
            } catch (e) { /* autoplay diblokir; abaikan */ }
        }

        function speak(text) {
            if (!('speechSynthesis' in window)) return;
            const synth = window.speechSynthesis;
            try { synth.cancel(); } catch (e) {}
            try { if (synth.paused) synth.resume(); } catch (e) {}
            const u = new SpeechSynthesisUtterance(text);
            u.lang = 'id-ID';
            u.rate = 1.1;
            u.pitch = 0.9;
            u.volume = 1.0;
            const voices = synth.getVoices();
            // Hanya gunakan voice Bahasa Indonesia. Jangan memakai voice bahasa
            // lain untuk membaca kalimat Indonesia; kalau tidak ada, biarkan
            // beep saja dan jangan pura-pura.
            const idVoice = voices.find(v => v.lang && v.lang.toLowerCase().startsWith('id'));
            if (!idVoice) return; // no Indonesian voice -> beep only
            try { u.voice = idVoice; } catch (e) { return; } // voice tidak valid -> beep saja
            try { synth.speak(u); } catch (e) { /* abaikan */ }
        }

        function beep() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                const ctx = audioCtx;
                if (ctx.state === 'suspended') ctx.resume();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.connect(gain);
                gain.connect(ctx.destination);
                const t = ctx.currentTime;
                osc.frequency.setValueAtTime(880, t);
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(0.08, t + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.25);
                osc.start(t);
                osc.stop(t + 0.25);
            } catch (e) { /* autoplay diblokir; abaikan */ }
        }

        function announce(c) {
            const poly = c.poly ? ('silakan masuk ke ' + c.poly) : 'silakan masuk';
            const doctor = c.doctor ? (', ' + c.doctor) : '';
            speak('Nomor antrean ' + c.code + ', ' + poly + doctor + '.');
        }

        function updateSoundButton() {
            const label = document.getElementById('sound-label');
            if (label) label.textContent = soundEnabled ? 'Suara: aktif' : 'Aktifkan Suara';
        }

        function checkAndAnnounce() {
            if (!soundEnabled) return;
            const key = currentKey(called);
            if (!key) return;
            if (localStorage.getItem(STORE_KEY) === key) return;
            localStorage.setItem(STORE_KEY, key);
            unlockAudio();
            beep();
            announce(called);
        }

        // Dipanggil lewat klik (user gesture) -> mengizinkan audio di browser
        function setSound(on) {
            soundEnabled = on;
            localStorage.setItem(SOUND_KEY, on ? '1' : '0');
            updateSoundButton();
            if (!on) { if (window.speechSynthesis) window.speechSynthesis.cancel(); return; }
            unlockAudio();
            if (called) {
                localStorage.setItem(STORE_KEY, currentKey(called));
                beep();
                announce(called);
            } else {
                speak('Suara pengumuman diaktifkan.');
            }
        }

        // Tombol uji: selalu mainkan beep + kalimat, tidak mengubah pengaturan
        function testSound() {
            unlockAudio();
            soundEnabled = true;
            localStorage.setItem(SOUND_KEY, '1');
            updateSoundButton();
            beep();
            speak('Uji suara pengumuman antrean. Nomor antrean B 0 0 3, Poli Gigi, silakan masuk.');
        }

        updateSoundButton();
        checkAndAnnounce();
    </script>
</body>
</html>