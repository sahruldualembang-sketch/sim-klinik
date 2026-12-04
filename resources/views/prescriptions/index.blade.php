<x-app-layout>
    <x-slot name="title">Resep</x-slot>

    <x-page-header title="Resep Obat" subtitle="Kelola resep dari dokter untuk dibawa pasien ke apotek luar.">
        <x-slot name="actions">
            @can('prescriptions.create')
                <a href="{{ route('prescriptions.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat Resep</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Resep hari ini" :value="$stats['total']" icon="pill" hint="dibuat hari ini" />
        <x-stat-card label="Baru dibuat" :value="$stats['menunggu']" icon="clock" hint="belum diberikan ke pasien" />
        <x-stat-card label="Diberikan ke pasien" :value="$stats['diserahkan']" icon="check" hint="diberikan hari ini" />
        <x-stat-card label="Batal" :value="$stats['batal']" icon="x" hint="dibatalkan" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('prescriptions.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[230px] flex-1">
                <label for="q" class="label">Cari resep / pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="No. resep, nama pasien, No. RM…">
                </div>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input w-[160px]">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Prescription::$statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary" type="submit">Terapkan</button>
            <a href="{{ route('prescriptions.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($prescriptions->isEmpty())
            <x-empty-state title="Belum ada resep" description="Resep yang dibuat dokter akan tampil di sini." icon="pill">
                <x-slot name="action">
                    @can('prescriptions.create')
                        <a href="{{ route('prescriptions.create') }}" class="btn-primary">Buat Resep</a>
                    @endcan
                </x-slot>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>No. Resep</th><th>Pasien</th><th>Dokter</th><th class="text-center">Item</th><th>Status</th><th>Dibuat</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($prescriptions as $prescription)
                            <tr>
                                <td>
                                    <p class="text-[11px] font-extrabold text-ink">{{ $prescription->no_resep }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $prescription->visit?->no_kunjungan }}</p>
                                </td>
                                <td>
                                    <p class="text-[11.5px] font-bold">{{ $prescription->visit?->patient?->name }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $prescription->visit?->patient?->no_rm }} · {{ $prescription->visit?->polyclinic?->name }}</p>
                                </td>
                                <td class="text-[11px]">{{ $prescription->doctor?->user?->name ?? '—' }}</td>
                                <td class="text-center"><span class="badge bg-[#f4f5fa] text-muted">{{ $prescription->items_count }}</span></td>
                                <td><x-badge :status="$prescription->status" :label="\App\Models\Prescription::$statusLabels[$prescription->status] ?? null" /></td>
                                <td class="text-[10.5px]">{{ $prescription->created_at?->locale('id')->translatedFormat('j M, H:i') }}</td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('prescriptions.show', $prescription) }}" class="btn-soft btn-sm">Detail</a>
                                        <a href="{{ route('prescriptions.pdf', $prescription) }}" class="btn-ghost btn-sm" title="Unduh PDF"><x-icon name="download" class="h-3.5 w-3.5" /></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $prescriptions->links() }}</div>
        @endif
    </div>
</x-app-layout>