<x-app-layout>
    <x-slot name="title">{{ $type === 'lab' ? 'Laboratorium' : 'Radiologi' }}</x-slot>

    <x-page-header :title="$type === 'lab' ? 'Laboratorium' : 'Radiologi'" subtitle="Kelola permintaan pemeriksaan penunjang dan verifikasi hasil.">
        <x-slot name="actions">
            @can('supporting.create')
                <a href="{{ route('supporting.create', ['type' => $type]) }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Permintaan Baru</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Lab menunggu" :value="$stats['lab_pending']" icon="flask" hint="belum selesai" />
        <x-stat-card label="Radiologi menunggu" :value="$stats['rad_pending']" icon="scan" hint="belum selesai" />
        <x-stat-card label="Terverifikasi" :value="$stats['verified_today']" icon="check" hint="hari ini" />
        <x-stat-card label="Permintaan hari ini" :value="$stats['total_today']" icon="file" hint="lab & radiologi" />
    </div>

    <div class="card mb-4 p-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="rounded-xl bg-[#f4f5fa] p-1">
                <a href="{{ route('supporting.index', ['type' => 'lab']) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $type === 'lab' ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">
                    <x-icon name="flask" class="h-3.5 w-3.5" /> Laboratorium
                </a>
                <a href="{{ route('supporting.index', ['type' => 'radiologi']) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $type === 'radiologi' ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">
                    <x-icon name="scan" class="h-3.5 w-3.5" /> Radiologi
                </a>
            </div>

            <form method="GET" action="{{ route('supporting.index') }}" class="flex flex-wrap items-end gap-2">
                <input type="hidden" name="type" value="{{ $type }}">
                <div class="min-w-[210px]">
                    <label class="label">Cari</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                        <input name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="No. permintaan, pasien…">
                    </div>
                </div>
                <div>
                    <label class="label">Status</label>
                    <select name="status" class="input w-[150px]">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SupportingRequest::$statusLabels as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn-primary">Filter</button>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        @if ($requests->isEmpty())
            <x-empty-state :title="'Belum ada permintaan '.($type === 'lab' ? 'laboratorium' : 'radiologi')" description="Permintaan dari dokter akan tampil di sini." :icon="$type === 'lab' ? 'flask' : 'scan'" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>No. Permintaan</th><th>Pasien</th><th>Pemeriksaan</th><th>Dokter</th><th>Status</th><th>Dibuat</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $supporting)
                            <tr>
                                <td><p class="text-[10.5px] font-extrabold">{{ $supporting->no_permintaan }}</p></td>
                                <td>
                                    <p class="text-[11.5px] font-bold">{{ $supporting->visit?->patient?->name }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $supporting->visit?->patient?->no_rm }}</p>
                                </td>
                                <td>
                                    <p class="text-[11px] font-semibold">{{ $supporting->examination_name }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $supporting->clinical_notes ? \Illuminate\Support\Str::limit($supporting->clinical_notes, 50) : '—' }}</p>
                                </td>
                                <td class="text-[10.5px]">{{ $supporting->doctor?->user?->name ?? '—' }}</td>
                                <td><x-badge :status="$supporting->status" /></td>
                                <td class="text-[10.5px]">{{ $supporting->created_at?->locale('id')->translatedFormat('j M, H:i') }}</td>
                                <td class="text-right">
                                    <a href="{{ route('supporting.show', $supporting) }}" class="btn-soft btn-sm">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $requests->links() }}</div>
        @endif
    </div>
</x-app-layout>