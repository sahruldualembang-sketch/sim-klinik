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
        <p class="mt-1 text-[40px] font-extrabold leading-none tracking-[-0.04em] text-primary-700">{{ $reservation['queue_code'] }}</p>
        <p class="mt-2 text-[11px] font-semibold text-muted">No. Kunjungan {{ $reservation['no_kunjungan'] }}</p>
    </div>

    <dl class="mt-5 space-y-2.5 text-[12px]">
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Pasien</dt>
            <dd class="font-bold text-ink">{{ $reservation['patient_name'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Poli</dt>
            <dd class="font-bold text-ink">{{ $reservation['polyclinic'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3 border-b border-line pb-2.5">
            <dt class="font-medium text-muted">Dokter</dt>
            <dd class="font-bold text-ink">{{ $reservation['doctor'] }}</dd>
        </div>
        <div class="flex items-center justify-between gap-3">
            <dt class="font-medium text-muted">Tanggal kunjungan</dt>
            <dd class="font-bold text-ink">{{ $reservation['visit_date'] }}</dd>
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
</x-guest-layout>
