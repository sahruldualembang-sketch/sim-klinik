<x-app-layout>
    <x-slot name="title">Pendaftaran</x-slot>

    <x-page-header title="Pendaftaran" :subtitle="'Kelola pendaftaran kunjungan · '.now()->locale('id')->translatedFormat('l, j F Y')">
        <x-slot name="actions">
            <a href="{{ route('queues.display') }}" target="_blank" class="btn-secondary">
                <x-icon name="monitor" class="h-4 w-4" /> Layar Antrean
            </a>
            @can('registrations.create')
                <a href="{{ route('registrations.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" /> Pendaftaran Baru
                </a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total kunjungan" :value="$stats['total']" icon="queue" hint="terdaftar hari ini" />
        <x-stat-card label="Menunggu" :value="$stats['menunggu']" icon="clock" hint="belum dipanggil" />
        <x-stat-card label="Sedang dilayani" :value="$stats['aktif']" icon="stethoscope" hint="dalam alur pelayanan" />
        <x-stat-card label="Selesai" :value="$stats['selesai']" icon="check" hint="kunjungan ditutup" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('registrations.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[210px] flex-1">
                <label for="q" class="label">Cari pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Nama atau No. RM…">
                </div>
            </div>
            <div>
                <label for="polyclinic_id" class="label">Poli</label>
                <select id="polyclinic_id" name="polyclinic_id" class="input w-[170px]">
                    <option value="">Semua poli</option>
                    @foreach ($polyclinics as $poly)
                        <option value="{{ $poly->id }}" @selected((string) request('polyclinic_id') === (string) $poly->id)>{{ $poly->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input w-[170px]">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Visit::$statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            @if ($q !== '' || request()->filled('polyclinic_id') || request()->filled('status'))
                <a href="{{ route('registrations.index') }}" class="btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between px-5 pb-3 pt-5 sm:px-6">
            <div>
                <h2 class="text-[14px] font-extrabold text-ink">Daftar kunjungan hari ini</h2>
                <p class="text-[10.5px] font-medium text-faint">Data tersusun dari pendaftaran terbaru.</p>
            </div>
            <span class="chip">{{ $visits->total() }} data</span>
        </div>

        @if ($visits->isEmpty())
            <x-empty-state title="Belum ada pendaftaran" description="Mulai dengan mendaftarkan pasien baru atau pasien lama." icon="user-plus">
                <x-slot name="action">
                    @can('registrations.create')
                        <a href="{{ route('registrations.create') }}" class="btn-primary">Pendaftaran Baru</a>
                    @endcan
                </x-slot>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>Antrean</th>
                            <th>Poli / Dokter</th>
                            <th>Jenis</th>
                            <th>Check-in</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visits as $visit)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-50 text-[9px] font-extrabold text-primary-700">{{ initials($visit->patient?->name) }}</span>
                                        <div class="min-w-0">
                                            @can('patients.view')
                                                <a href="{{ route('patients.show', $visit->patient) }}" class="block truncate text-[11.5px] font-bold text-ink hover:text-primary-600">{{ $visit->patient?->name }}</a>
                                            @else
                                                <span class="block truncate text-[11.5px] font-bold text-ink">{{ $visit->patient?->name }}</span>
                                            @endcan
                                            <p class="text-[9.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-primary-50 text-primary-700">{{ $visit->queue_code }}</span>
                                    <p class="mt-1 text-[9px] font-medium text-faint">{{ $visit->no_kunjungan }}</p>
                                </td>
                                <td>
                                    <p class="text-[11.5px] font-semibold">{{ $visit->polyclinic?->name }}</p>
                                    <p class="text-[10px] font-medium text-faint">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td><span class="chip capitalize">{{ $visit->visit_type }}</span></td>
                                <td class="text-[11px]">{{ $visit->check_in_at?->format('H:i') ?? '—' }}</td>
                                <td><x-badge :status="$visit->status" /></td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        @if ($visit->status !== \App\Models\Visit::STATUS_BATAL)
                                            <a href="{{ route('registrations.ticket', $visit) }}" class="btn-soft btn-sm" title="Cetak karcis antrean untuk pasien">Karcis</a>
                                        @endif
                                        @can('medical-records.view')
                                            <a href="{{ route('medical-records.show', $visit) }}" class="btn-ghost btn-sm">Rekam</a>
                                        @endcan
                                        @if ($visit->invoice)
                                            @can('invoices.view')
                                                <a href="{{ route('cashier.show', $visit->invoice) }}" class="btn-secondary btn-sm">Tagihan</a>
                                            @endcan
                                        @endif
                                    </div>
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