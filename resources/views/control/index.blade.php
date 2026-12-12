<x-app-layout>
    <x-slot name="title">Jadwal Kontrol</x-slot>

    <x-page-header title="Jadwal Kontrol" subtitle="Daftar kontrol pasien dari tanggal tindak lanjut pada rekam medis.">
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-3">
        <x-stat-card label="Total kontrol" :value="$stats['total']" icon="calendar" hint="dengan tanggal kontrol" />
        <x-stat-card label="Mendatang" :value="$stats['mendatang']" icon="calendar-check" hint="hari ini dan sesudahnya" />
        <x-stat-card label="Terlewat" :value="$stats['terlewat']" icon="clock" hint="belum tercatat kontrol" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('control.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label for="from" class="label">Dari tanggal</label>
                <input id="from" name="from" value="{{ request('from') }}" type="date" class="input w-[160px]">
            </div>
            <div>
                <label for="to" class="label">Sampai tanggal</label>
                <input id="to" name="to" value="{{ request('to') }}" type="date" class="input w-[160px]">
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
                <label for="doctor_id" class="label">Dokter</label>
                <select id="doctor_id" name="doctor_id" class="input w-[180px]">
                    <option value="">Semua dokter</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected((string) request('doctor_id') === (string) $doctor->id)>{{ $doctor->user?->name ?? 'Dokter' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input w-[150px]">
                    <option value="mendatang" @selected($status === 'mendatang')>Mendatang</option>
                    <option value="terlewat" @selected($status === 'terlewat')>Terlewat</option>
                    <option value="semua" @selected($status === 'semua')>Semua</option>
                </select>
            </div>
            <button class="btn-primary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            <a href="{{ route('control.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($records->isEmpty())
            <x-empty-state title="Belum ada jadwal kontrol" description="Jadwal kontrol muncul setelah dokter mengisi tanggal tindak lanjut pada rekam medis." icon="calendar" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal kontrol</th>
                            <th>Pasien</th>
                            <th>Poli / Dokter</th>
                            <th>Diagnosis</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($records as $record)
                            <tr>
                                <td>
                                    <p class="text-[11px] font-bold text-ink">{{ $record->follow_up_date?->locale('id')->translatedFormat('j M Y') }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $record->follow_up_date?->locale('id')->translatedFormat('l') }}</p>
                                </td>
                                <td>
                                    @can('patients.view')
                                        <a href="{{ route('patients.show', $record->visit->patient) }}" class="text-[11.5px] font-bold text-ink hover:text-primary-600">{{ $record->visit->patient?->name }}</a>
                                    @else
                                        <span class="text-[11.5px] font-bold text-ink">{{ $record->visit->patient?->name }}</span>
                                    @endcan
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $record->visit->patient?->no_rm }} · {{ $record->visit->patient?->age }} thn</p>
                                </td>
                                <td>
                                    <p class="text-[11px] font-semibold">{{ $record->visit->polyclinic?->name }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $record->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td>
                                    <p class="max-w-[170px] truncate text-[11px] font-semibold">{{ $record->diagnosis ?: '—' }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $record->icd10_code ?: 'Tanpa kode ICD' }}</p>
                                </td>
                                <td>
                                    @if ($record->follow_up_date && $record->follow_up_date->isPast() && ! $record->follow_up_date->isToday())
                                        <x-badge status="batal" label="Terlewat" />
                                    @else
                                        <x-badge status="terverifikasi" label="Mendatang" />
                                    @endif
                                </td>
                                <td class="text-right">
                                    @can('medical-records.view')
                                        <a href="{{ route('medical-records.show', $record->visit) }}" class="btn-ghost btn-sm">Lihat RME</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $records->links() }}</div>
        @endif
    </div>
</x-app-layout>
