<x-app-layout>
    <x-slot name="title">Rekam Medis</x-slot>

    <x-page-header title="Rekam Medis Elektronik" subtitle="Dokumentasi SOAP, diagnosis, dan riwayat layanan pasien.">
        <x-slot name="actions">
            @can('procedures.view')
                <a href="{{ route('procedures.index') }}" class="btn-secondary"><x-icon name="stethoscope" class="h-4 w-4" /> Tindakan</a>
            @endcan
            @can('prescriptions.create')
                <a href="{{ route('prescriptions.create') }}" class="btn-primary"><x-icon name="pill" class="h-4 w-4" /> Buat Resep</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Kunjungan hari ini" :value="$stats['today']" icon="queue" hint="seluruh poli" />
        <x-stat-card label="Sudah diisi RME" :value="$stats['with_record']" icon="clipboard" hint="hari ini" />
        <x-stat-card label="Final hari ini" :value="$stats['final']" icon="check" hint="terkunci & teraudit" />
        <x-stat-card label="Jadwal kontrol" :value="$stats['follow_up']" icon="calendar" hint="kontrol mendatang" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('medical-records.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[220px] flex-1">
                <label for="q" class="label">Cari pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Nama atau No. RM…">
                </div>
            </div>
            <div>
                <label for="polyclinic_id" class="label">Poli</label>
                <select id="polyclinic_id" name="polyclinic_id" class="input w-[160px]">
                    <option value="">Semua poli</option>
                    @foreach ($polyclinics as $poly)
                        <option value="{{ $poly->id }}" @selected((string) request('polyclinic_id') === (string) $poly->id)>{{ $poly->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status kunjungan</label>
                <select id="status" name="status" class="input w-[170px]">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Visit::$statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            <a href="{{ route('medical-records.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($visits->isEmpty())
            <x-empty-state title="Belum ada kunjungan" description="Rekam medis akan tampil setelah ada kunjungan pada 30 hari terakhir." icon="clipboard" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>Kunjungan</th>
                            <th>Poli / Dokter</th>
                            <th>Vital</th>
                            <th>Diagnosis</th>
                            <th>RME</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visits as $visit)
                            <tr>
                                <td>
                                    @can('patients.view')
                                        <a href="{{ route('patients.show', $visit->patient) }}" class="text-[11.5px] font-bold text-ink hover:text-primary-600">{{ $visit->patient?->name }}</a>
                                    @else
                                        <span class="text-[11.5px] font-bold text-ink">{{ $visit->patient?->name }}</span>
                                    @endcan
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }} · {{ $visit->patient?->age }} thn</p>
                                </td>
                                <td>
                                    <p class="text-[11px] font-semibold">{{ $visit->visit_date?->locale('id')->translatedFormat('j M Y') }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $visit->queue_code }} · {{ $visit->no_kunjungan }}</p>
                                </td>
                                <td>
                                    <p class="text-[11px] font-semibold">{{ $visit->polyclinic?->name }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td>
                                    @if ($visit->latestVitalSign)
                                        <span class="text-[10.5px] font-bold text-ink">{{ $visit->latestVitalSign->blood_pressure }}</span>
                                        <p class="text-[9px] font-medium text-faint">{{ $visit->latestVitalSign->temperature }}°C · {{ $visit->latestVitalSign->pulse }} bpm</p>
                                    @else
                                        <span class="text-[10px] font-medium text-faint">Belum</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($visit->medicalRecord?->diagnosis)
                                        <p class="max-w-[170px] truncate text-[11px] font-semibold">{{ $visit->medicalRecord->diagnosis }}</p>
                                        <p class="text-[9.5px] font-medium text-faint">{{ $visit->medicalRecord->icd10_code ?: 'Tanpa kode ICD' }}</p>
                                    @else
                                        <span class="text-[10px] font-medium text-faint">Belum diisi</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($visit->medicalRecord)
                                        @if ($visit->medicalRecord->status === 'final')
                                            <x-badge status="terverifikasi" label="Final" />
                                        @else
                                            <x-badge status="diproses" label="Draft" />
                                        @endif
                                    @else
                                        <x-badge :status="$visit->status" />
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        @can('medical-records.view')
                                            <a href="{{ route('medical-records.show', $visit) }}" class="btn-ghost btn-sm">Lihat</a>
                                        @endcan
                                        @can('medical-records.update')
                                            <a href="{{ route('medical-records.edit', $visit) }}" class="btn-soft btn-sm">{{ $visit->medicalRecord ? 'Edit' : 'Isi RME' }}</a>
                                        @endcan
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