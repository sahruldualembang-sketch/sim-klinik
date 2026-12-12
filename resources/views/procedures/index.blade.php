<x-app-layout>
    <x-slot name="title">Pemeriksaan & Tindakan</x-slot>

    <x-page-header title="Pemeriksaan & Tindakan" subtitle="Catat tindakan medis pasien berdasarkan master tarif klinik.">
        <x-slot name="actions">
            @can('medical-records.view')
                <a href="{{ route('medical-records.index') }}" class="btn-secondary"><x-icon name="clipboard" class="h-4 w-4" /> Rekam Medis</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Kunjungan hari ini" :value="$stats['visits']" icon="queue" hint="seluruh poli" />
        <x-stat-card label="Dengan tindakan" :value="$stats['with_procedures']" icon="stethoscope" hint="kunjungan" />
        <x-stat-card label="Total tindakan" :value="$stats['procedures']" icon="activity" hint="dicatat hari ini" />
        <x-stat-card label="Nilai tindakan" :value="rupiah($stats['value'])" icon="wallet" hint="sebelum diskon" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('procedures.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[240px] flex-1">
                <label for="q" class="label">Cari pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Nama atau No. RM…">
                </div>
            </div>
            <button class="btn-primary" type="submit">Cari</button>
            @if ($q !== '')<a href="{{ route('procedures.index') }}" class="btn-ghost">Reset</a>@endif
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($visits->isEmpty())
            <x-empty-state title="Belum ada kunjungan" description="Tindakan dapat dicatat setelah pasien terdaftar hari ini." icon="stethoscope" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>Antrean</th>
                            <th>Poli / Dokter</th>
                            <th class="text-center">Tindakan</th>
                            <th>Nilai</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visits as $visit)
                            <tr>
                                <td>
                                    <p class="text-[11.5px] font-bold text-ink">{{ $visit->patient?->name }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }}</p>
                                </td>
                                <td><span class="badge bg-primary-50 text-primary-700">{{ $visit->queue_code }}</span></td>
                                <td>
                                    <p class="text-[11px] font-semibold">{{ $visit->polyclinic?->name }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td class="text-center"><span class="badge bg-[#f4f5fa] text-muted">{{ $visit->procedures_count }}</span></td>
                                <td class="text-[11px] font-semibold">{{ rupiah($visit->procedures_sum_subtotal ?? 0) }}</td>
                                <td><x-badge :status="$visit->status" /></td>
                                <td class="text-right">
                                    @can('procedures.view')
                                        <a href="{{ route('procedures.manage', $visit) }}" class="btn-soft btn-sm">Kelola Tindakan</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $visits->links() }}</div>
        @endif
    </div>
</x-app-layout>