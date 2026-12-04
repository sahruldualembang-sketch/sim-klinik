<x-app-layout>
    <x-slot name="title">Resep {{ $prescription->no_resep }}</x-slot>

    <x-page-header :title="'Resep '.$prescription->no_resep" :subtitle="$prescription->visit?->patient?->name.' · '.$prescription->visit?->patient?->no_rm">
        <x-slot name="actions">
            <a href="{{ route('prescriptions.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
            <a href="{{ route('prescriptions.pdf', $prescription) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Unduh PDF</a>
            @if ($prescription->visit)
                @can('medical-records.view')
                    <a href="{{ route('medical-records.show', $prescription->visit) }}" class="btn-primary"><x-icon name="clipboard" class="h-4 w-4" /> Rekam Medis</a>
                @endcan
            @endif
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <div class="card overflow-hidden bg-white">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line bg-[#fafbfe] px-6 py-5">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-600 text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z"/><path d="M12 10.5v4M10 12.5h4"/></svg>
                        </span>
                        <div>
                            <p class="text-[14px] font-extrabold tracking-[-0.02em]">{{ setting('name', 'Klinik Sehat Nusantara') }}</p>
                            <p class="text-[9px] font-medium text-faint">{{ setting('address', '') }}</p>
                            <p class="text-[9px] font-medium text-faint">{{ setting('phone', '') }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-[16px] font-extrabold uppercase tracking-wider text-primary-700">Resep Obat</p>
                        <p class="text-[10.5px] font-bold text-ink">{{ $prescription->no_resep }}</p>
                        <p class="text-[9.5px] font-medium text-faint">{{ $prescription->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 px-6 py-5 sm:grid-cols-2">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-widest text-faint">Pasien</p>
                        <p class="mt-1 text-[13px] font-extrabold text-ink">{{ $prescription->visit?->patient?->name }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $prescription->visit?->patient?->no_rm }} · {{ $prescription->visit?->patient?->age }} tahun · {{ $prescription->visit?->patient?->gender_label }}</p>
                        <p class="text-[10px] font-medium text-muted">{{ $prescription->visit?->patient?->phone ?: '—' }}</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-faint">Dokter penulis</p>
                        <p class="mt-1 text-[13px] font-extrabold text-ink">{{ $prescription->doctor?->user?->name ?? 'Dokter' }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $prescription->doctor?->specialization }}</p>
                        <p class="text-[10px] font-medium text-muted">{{ $prescription->visit?->polyclinic?->name }} · {{ $prescription->visit?->visit_date?->format('d/m/Y') }}</p>
                    </div>
                </div>

                <div class="px-6 pb-6">
                    <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-primary-700">R/ Daftar obat</p>
                    <div class="overflow-hidden rounded-xl border border-line">
                        <table class="w-full text-left">
                            <thead class="bg-[#fafbfe]">
                                <tr>
                                    <th class="px-4 py-2.5 text-[9px] font-bold uppercase tracking-wider text-faint">No</th>
                                    <th class="px-4 py-2.5 text-[9px] font-bold uppercase tracking-wider text-faint">Nama obat</th>
                                    <th class="px-4 py-2.5 text-[9px] font-bold uppercase tracking-wider text-faint">Dosis</th>
                                    <th class="px-4 py-2.5 text-[9px] font-bold uppercase tracking-wider text-faint">Aturan pakai</th>
                                    <th class="px-4 py-2.5 text-right text-[9px] font-bold uppercase tracking-wider text-faint">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($prescription->items as $item)
                                    <tr class="border-t border-line">
                                        <td class="px-4 py-3 text-[10.5px] font-bold text-faint">{{ $loop->iteration }}</td>
                                        <td class="px-4 py-3">
                                            <p class="text-[11.5px] font-bold text-ink">{{ $item->medicine_name }}</p>
                                            @if ($item->notes)<p class="text-[9.5px] font-medium text-faint">{{ $item->notes }}</p>@endif
                                        </td>
                                        <td class="px-4 py-3 text-[10.5px]">{{ $item->dosage ?: '—' }}</td>
                                        <td class="px-4 py-3 text-[10.5px]">{{ $item->usage_rule ?: '—' }}</td>
                                        <td class="px-4 py-3 text-right text-[11px] font-extrabold">{{ $item->quantity }} {{ $item->unit }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($prescription->notes)
                        <div class="mt-4 rounded-xl bg-[#fafbfe] px-4 py-3">
                            <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Catatan</p>
                            <p class="mt-1 text-[10.5px] font-medium leading-relaxed text-ink/80">{{ $prescription->notes }}</p>
                        </div>
                    @endif

                    <div class="mt-8 flex justify-end">
                        <div class="text-center">
                            <p class="text-[9.5px] font-medium text-faint">{{ setting('name') }}, {{ $prescription->created_at?->locale('id')->translatedFormat('j F Y') }}</p>
                            <div class="mt-10 w-48 border-t border-ink/20 pt-1.5">
                                <p class="text-[10.5px] font-bold text-ink">{{ $prescription->doctor?->user?->name ?? 'Dokter' }}</p>
                                <p class="text-[9px] font-medium text-faint">{{ $prescription->doctor?->sip_number }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <h3 class="text-[12.5px] font-extrabold text-ink">Status resep</h3>
                    <x-badge :status="$prescription->status" />
                </div>

                <div class="mt-4 space-y-3">
                    @foreach (['menunggu' => 'Dikirim ke farmasi', 'diproses' => 'Sedang disiapkan', 'siap' => 'Siap diambil', 'diserahkan' => 'Diserahkan ke pasien'] as $key => $label)
                        @php
                            $order = array_search($prescription->status, ['menunggu', 'diproses', 'siap', 'diserahkan'], true);
                            $position = array_search($key, ['menunggu', 'diproses', 'siap', 'diserahkan'], true);
                            $done = $order !== false && $position <= $order;
                        @endphp
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-6 w-6 place-items-center rounded-full {{ $done ? 'bg-primary-600 text-white' : 'bg-[#f4f5fa] text-faint' }}">
                                @if ($done)<x-icon name="check" class="h-3 w-3" />@else<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif
                            </span>
                            <span class="text-[10.5px] font-semibold {{ $done ? 'text-ink' : 'text-faint' }}">{{ $label }}</span>
                        </div>
                    @endforeach
                </div>

                @if ($prescription->dispensed_at)
                    <p class="mt-3 text-[9.5px] font-medium text-faint">Diserahkan {{ $prescription->dispensed_at->locale('id')->translatedFormat('j M Y, H:i') }} oleh {{ $prescription->dispenser?->name }}</p>
                @endif

                @can('prescriptions.dispense')
                    @if ($prescription->status !== 'diserahkan')
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                            @if ($prescription->status === 'menunggu')
                                <form method="POST" action="{{ route('prescriptions.status', $prescription) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="diproses"><button class="btn-soft btn-sm">Proses Resep</button></form>
                            @elseif ($prescription->status === 'diproses')
                                <form method="POST" action="{{ route('prescriptions.status', $prescription) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="siap"><button class="btn-primary btn-sm">Siap Diambil</button></form>
                            @elseif ($prescription->status === 'siap')
                                <form method="POST" action="{{ route('prescriptions.status', $prescription) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="diserahkan"><button class="btn-primary btn-sm">Serahkan Obat</button></form>
                            @endif
                            @if ($prescription->status !== 'batal')
                                <form method="POST" action="{{ route('prescriptions.status', $prescription) }}" onsubmit="return confirm('Batalkan resep ini?')">@csrf @method('PATCH')<input type="hidden" name="status" value="batal"><button class="btn-ghost btn-sm text-red-500">Batalkan</button></form>
                            @endif
                        </div>
                    @endif
                @endcan
            </div>

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Pasien</h3>
                <p class="mt-2 text-[12px] font-bold text-ink">{{ $prescription->visit?->patient?->name }}</p>
                <p class="text-[10px] font-semibold text-faint">{{ $prescription->visit?->patient?->no_rm }}</p>
                @if ($prescription->visit?->patient?->allergies && strtolower($prescription->visit->patient->allergies) !== 'tidak ada')
                    <div class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] font-semibold text-amber-700">Alergi: {{ $prescription->visit->patient->allergies }}</div>
                @endif
                @can('patients.view')
                    <a href="{{ route('patients.show', $prescription->visit->patient) }}" class="btn-secondary mt-3 w-full">Profil pasien</a>
                @endcan
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="printer" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Cetak resep</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Gunakan tombol “Unduh PDF” untuk mencetak resep pada kertas A5.</p>
            </div>
        </aside>
    </div>
</x-app-layout>