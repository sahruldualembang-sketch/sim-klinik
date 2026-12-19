<x-guest-layout>
    <div class="text-center">
        <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-emerald-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
        </span>
        <h1 class="mt-4 text-[22px] font-extrabold tracking-[-0.03em] text-ink">Reservasi Berhasil</h1>
        <p class="mt-1 text-[12px] font-medium leading-relaxed text-muted">
            Simpan nomor antrean di bawah ini dan tunjukkan saat check-in di loket pada tanggal kunjungan.
        </p>
    </div>

    <div class="mt-6 rounded-2xl border border-line bg-[#f7f8fc] p-5 text-center">
        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-faint">Nomor Antrean</p>
        <p id="my-queue-code" class="mt-1 text-[40px] font-extrabold leading-none tracking-[-0.04em] text-primary-700">{{ $reservation['queue_code'] }}</p>
        <p class="mt-2 text-[11px] font-semibold text-muted">No. Kunjungan {{ $reservation['no_kunjungan'] }}</p>
    </div>

    @if (! empty($reservation['status_url']))
        <div class="mt-4 rounded-2xl border border-primary-100 bg-primary-50/60 p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-primary-700">Pantau Antrean Real-Time</p>
                <span class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-700">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span> Live · <span id="rt-updated">-</span>
                </span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2.5 text-center">
                <div class="rounded-xl bg-white p-3">
                    <p class="text-[9.5px] font-bold uppercase tracking-wider text-faint">Sedang Dipanggil</p>
                    <p id="rt-current-called" class="mt-1 text-[20px] font-extrabold text-ink">—</p>
                </div>
                <div class="rounded-xl bg-white p-3">
                    <p class="text-[9.5px] font-bold uppercase tracking-wider text-faint">Posisi / Status Anda</p>
                    <p id="rt-ahead" class="mt-1 text-[13px] font-extrabold text-primary-700">Memuat…</p>
                </div>
            </div>
        </div>
    @endif

    <dl class="mt-5 space-y-2.5 text-[12px]">
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Pasien</dt>
            <dd class="font-bold text-ink">{{ $reservation['patient_name'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Poli</dt>
            <dd id="rt-polyclinic" class="font-bold text-ink">{{ $reservation['polyclinic'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Dokter</dt>
            <dd id="rt-doctor" class="font-bold text-ink">{{ $reservation['doctor'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Tanggal kunjungan</dt>
            <dd class="font-bold text-ink">{{ $reservation['visit_date'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3">
            <dt class="font-medium text-muted">Jaminan / BPJS</dt>
            <dd class="font-bold text-ink">
                {{ $reservation['visit_type'] ?? 'Umum' }}
                @if (! empty($reservation['bpjs_number']))
                    ({{ $reservation['bpjs_number'] }})
                @endif
            </dd>
        </div>
    </dl>

    <div class="mt-6 flex flex-col gap-2">
        @if (! empty($reservation['ticket_url']))
            <a href="{{ $reservation['ticket_url'] }}" class="btn-primary w-full justify-center">Unduh Bukti Antrean (PDF)</a>
        @endif
        <button type="button" onclick="window.print()" class="btn-secondary w-full justify-center">Cetak / Simpan Halaman</button>
        <a href="{{ route('portal.create') }}" class="btn-ghost w-full justify-center">Buat Reservasi Lain</a>
    </div>
    <p class="mt-3 text-center text-[10.5px] font-medium text-faint">Simpan bukti PDF atau screenshot layar ini. Datanglah 15 menit sebelum jadwal praktik dan lakukan check-in di loket pendaftaran.</p>

    @if (! empty($reservation['status_url']))
        <script>
            (function () {
                var statusUrl = @json($reservation['status_url']);
                var elCode = document.getElementById('my-queue-code');
                var elPoly = document.getElementById('rt-polyclinic');
                var elDoctor = document.getElementById('rt-doctor');
                var elCurrent = document.getElementById('rt-current-called');
                var elAhead = document.getElementById('rt-ahead');
                var elUpdated = document.getElementById('rt-updated');

                function updateLiveClock() {
                    if (!elUpdated) return;
                    elUpdated.textContent = new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false,
                    });
                }

                function pollStatus() {
                    fetch(statusUrl, { cache: 'no-store', headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.ok ? r.json() : null; })
                        .then(function (data) {
                            if (!data) return;
                            if (elCode && data.my_queue_code) elCode.textContent = data.my_queue_code;
                            if (elPoly && data.polyclinic) elPoly.textContent = data.polyclinic;
                            if (elDoctor && data.doctor) elDoctor.textContent = data.doctor;
                            if (elCurrent) elCurrent.textContent = data.current_called_code || 'Belum ada';
                            if (elAhead) {
                                if (data.my_status === 'dipanggil') {
                                    elAhead.textContent = 'Giliran Anda! Silakan masuk';
                                } else if (data.my_status === 'menunggu') {
                                    elAhead.textContent = data.ahead_count === 0
                                        ? 'Berikutnya (0 di depan)'
                                        : data.ahead_count + ' antrean di depan';
                                } else {
                                    elAhead.textContent = data.my_status_label || data.my_status;
                                }
                            }
                        })
                        .catch(function () {});
                }

                updateLiveClock();
                setInterval(updateLiveClock, 1000);
                pollStatus();
                setInterval(pollStatus, 5000);
            })();
        </script>
    @endif
</x-guest-layout>
