<x-app-layout>
    <x-slot name="title">Data Pasien</x-slot>

    <x-page-header title="Data Pasien" subtitle="Kelola identitas, kontak, dan riwayat kunjungan pasien klinik.">
        <x-slot name="actions">
            @can('registrations.view')
                <a href="{{ route('registrations.index') }}" class="btn-secondary">
                    <x-icon name="queue" class="h-4 w-4" /> Antrean hari ini
                </a>
            @endcan
            @can('patients.create')
                <a href="{{ route('patients.create') }}" class="btn-primary">
                    <x-icon name="user-plus" class="h-4 w-4" /> Tambah Pasien
                </a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total pasien" :value="$stats['total']" icon="users" hint="seluruh pasien terdaftar" />
        <x-stat-card label="Pasien aktif" :value="$stats['active']" icon="heart" hint="dapat didaftarkan kembali" />
        <x-stat-card label="Pasien baru" :value="$stats['new_month']" icon="user-plus" hint="bulan ini" />
        <x-stat-card label="Berkunjung" :value="$stats['visited_month']" icon="calendar-check" hint="bulan ini" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('patients.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[220px] flex-1">
                <label for="q" class="label">Cari pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint">
                        <x-icon name="search" class="h-4 w-4" />
                    </span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Nama, No. RM, NIK, atau telepon…">
                </div>
            </div>
            <div>
                <label for="gender" class="label">Jenis kelamin</label>
                <select id="gender" name="gender" class="input w-[150px]">
                    <option value="">Semua</option>
                    <option value="L" @selected(request('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(request('gender') === 'P')>Perempuan</option>
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input w-[140px]">
                    <option value="">Semua</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                    <option value="arsip" @selected(request('status') === 'arsip')>Arsip</option>
                </select>
            </div>
            <button class="btn-primary" type="submit"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            @if ($q !== '' || request()->filled('gender') || request()->filled('status'))
                <a href="{{ route('patients.index') }}" class="btn-ghost">Reset</a>
            @endif
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($patients->isEmpty())
            <x-empty-state title="Pasien tidak ditemukan" description="Ubah kata kunci pencarian atau daftarkan pasien baru." icon="users">
                <x-slot name="action">
                    @can('patients.create')
                        <a href="{{ route('patients.create') }}" class="btn-primary">Tambah Pasien</a>
                    @endcan
                </x-slot>
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pasien</th>
                            <th>NIK</th>
                            <th>Usia / JK</th>
                            <th>Kontak</th>
                            <th class="text-center">Kunjungan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($patients as $patient)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-50 text-[10px] font-extrabold text-primary-700">{{ initials($patient->name) }}</span>
                                        <div class="min-w-0">
                                            <a href="{{ route('patients.show', $patient) }}" class="block truncate text-[12px] font-bold text-ink hover:text-primary-600">{{ $patient->name }}</a>
                                            <p class="text-[10px] font-semibold text-faint">{{ $patient->no_rm }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-[11px]">{{ $patient->nik ?: '—' }}</td>
                                <td>
                                    <p class="text-[11.5px] font-semibold">{{ $patient->age }} tahun</p>
                                    <p class="text-[10px] font-medium text-faint">{{ $patient->gender_label }}</p>
                                </td>
                                <td>
                                    <p class="text-[11px]">{{ $patient->phone ?: '—' }}</p>
                                    <p class="max-w-[160px] truncate text-[10px] font-medium text-faint">{{ $patient->city ?: $patient->address }}</p>
                                </td>
                                <td class="text-center"><span class="badge bg-[#f4f5fa] text-muted">{{ $patient->visits_count }}</span></td>
                                <td>
                                    @if ($patient->trashed())
                                        <x-badge status="nonaktif" label="Arsip" />
                                    @elseif ($patient->is_active)
                                        <x-badge status="aktif" label="Aktif" />
                                    @else
                                        <x-badge status="nonaktif" label="Nonaktif" />
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('patients.show', $patient) }}" class="btn-ghost btn-sm" title="Lihat detail"><x-icon name="eye" class="h-3.5 w-3.5" /></a>
                                        @if ($patient->trashed())
                                            @can('patients.delete')
                                                <form method="POST" action="{{ route('patients.restore', $patient->id) }}" onsubmit="return confirm('Pulihkan data pasien ini?')">
                                                    @csrf
                                                    <button class="btn-soft btn-sm" title="Pulihkan pasien"><x-icon name="refresh" class="h-3.5 w-3.5" /> Pulihkan</button>
                                                </form>
                                            @endcan
                                        @else
                                            @can('patients.update')
                                                <a href="{{ route('patients.edit', $patient) }}" class="btn-ghost btn-sm" title="Edit pasien"><x-icon name="edit" class="h-3.5 w-3.5" /></a>
                                            @endcan
                                            @can('registrations.create')
                                                <a href="{{ route('registrations.create', ['patient_id' => $patient->id]) }}" class="btn-soft btn-sm" title="Daftarkan kunjungan"><x-icon name="plus" class="h-3.5 w-3.5" /></a>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $patients->links() }}</div>
        @endif
    </div>
</x-app-layout>