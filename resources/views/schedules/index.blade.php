<x-app-layout>
    <x-slot name="title">Jadwal Dokter</x-slot>

    @php
        $allSchedules = $doctors->flatMap->schedules;
        $weekSessions = $allSchedules->whereIn('day_of_week', [1, 2, 3, 4, 5, 6])->count();
        $weekQuota = $allSchedules->whereIn('day_of_week', [1, 2, 3, 4, 5, 6])->sum('quota');
    @endphp

    <div x-data="{ addOpen: false, editOpen: false, edit: {} }" @open-add-schedule.window="if (!edit.day_of_week) { edit = { day_of_week: 1, start_time: '08:00', end_time: '14:00', quota: 20, is_active: true }; } addOpen = true">
    <x-page-header title="Jadwal Dokter" subtitle="Atur jadwal praktik mingguan, kuota pasien, dan penyesuaian insidental.">
        <x-slot name="actions">
            @can('schedules.manage')
                <button type="button" class="btn-primary" @click="$dispatch('open-add-schedule')">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Jadwal
                </button>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Dokter aktif" :value="$doctors->count()" icon="stethoscope" hint="dokter terdaftar" />
        <x-stat-card label="Sesi per minggu" :value="$weekSessions" icon="calendar-check" hint="Senin–Sabtu" />
        <x-stat-card label="Total kuota" :value="$weekQuota" icon="users" hint="kapasitas mingguan" />
        <x-stat-card label="Penyesuaian" :value="$overrides->count()" icon="calendar" hint="cuti / jadwal khusus" />
    </div>

    <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
            @foreach ($days as $dayNumber => $dayName)
                @if ($dayNumber === 0)
                    @continue
                @endif
                <div class="card p-3.5">
                    <div class="mb-2.5 flex items-center justify-between">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-ink">{{ $dayName }}</p>
                        @can('schedules.manage')
                            <button type="button" class="grid h-6 w-6 place-items-center rounded-lg text-faint transition hover:bg-primary-50 hover:text-primary-600"
                                    @click="edit = { day_of_week: {{ $dayNumber }}, doctor_id: '', polyclinic_id: '', start_time: '08:00', end_time: '14:00', quota: 20, is_active: true }; addOpen = true"
                                    title="Tambah jadwal {{ $dayName }}">
                                <x-icon name="plus" class="h-3.5 w-3.5" />
                            </button>
                        @endcan
                    </div>

                    <div class="space-y-2">
                        @forelse ($allSchedules->where('day_of_week', $dayNumber)->sortBy('start_time') as $schedule)
                            <div class="group rounded-xl border border-line bg-[#fafbfe] p-2.5 transition hover:border-primary-200 hover:bg-primary-50/40">
                                <div class="flex items-start justify-between gap-1">
                                    <p class="min-w-0 flex-1 truncate text-[10.5px] font-extrabold text-ink">{{ $schedule->doctor?->user?->name }}</p>
                                    @can('schedules.manage')
                                        <div class="flex shrink-0 gap-0.5 opacity-0 transition group-hover:opacity-100">
                                            <button type="button" class="grid h-5 w-5 place-items-center rounded text-faint hover:text-primary-600"
                                                    @click="edit = {
                                                        id: {{ $schedule->id }},
                                                        doctor_id: '{{ $schedule->doctor_id }}',
                                                        polyclinic_id: '{{ $schedule->polyclinic_id }}',
                                                        day_of_week: {{ $schedule->day_of_week }},
                                                        start_time: '{{ substr($schedule->start_time, 0, 5) }}',
                                                        end_time: '{{ substr($schedule->end_time, 0, 5) }}',
                                                        quota: {{ $schedule->quota }},
                                                        is_active: {{ $schedule->is_active ? 'true' : 'false' }}
                                                    }; editOpen = true" title="Edit">
                                                <x-icon name="edit" class="h-3 w-3" />
                                            </button>
                                            <form method="POST" action="{{ route('schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                                @csrf @method('DELETE')
                                                <button class="grid h-5 w-5 place-items-center rounded text-faint hover:text-red-500" title="Hapus"><x-icon name="trash" class="h-3 w-3" /></button>
                                            </form>
                                        </div>
                                    @endcan
                                </div>
                                <p class="mt-0.5 truncate text-[9px] font-semibold text-faint">{{ $schedule->polyclinic?->name }}</p>
                                <div class="mt-1.5 flex items-center justify-between">
                                    <span class="text-[9.5px] font-bold text-primary-700">{{ $schedule->time_range }}</span>
                                    <span class="badge bg-white text-muted">{{ $schedule->quota }} kuota</span>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-[9.5px] font-medium text-faint">Tidak ada jadwal</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
            <div class="card overflow-hidden xl:col-span-2">
                <div class="px-5 pb-3 pt-5">
                    <h2 class="text-[14px] font-extrabold text-ink">Penyesuaian jadwal</h2>
                    <p class="text-[10.5px] font-medium text-faint">Cuti, jadwal pengganti, atau perubahan kuota pada tanggal tertentu.</p>
                </div>
                @if ($overrides->isEmpty())
                    <x-empty-state title="Belum ada penyesuaian" description="Jadwal mingguan berlaku normal." icon="calendar" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Tanggal</th><th>Dokter</th><th>Ketersediaan</th><th>Jam / Kuota</th><th>Alasan</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($overrides as $override)
                                    <tr>
                                        <td class="text-[11px] font-bold">{{ $override->date?->locale('id')->translatedFormat('j M Y') }}</td>
                                        <td class="text-[11px]">{{ $override->doctor?->user?->name }}</td>
                                        <td>
                                            @if ($override->is_available)
                                                <x-badge status="aktif" label="Tersedia" />
                                            @else
                                                <x-badge status="batal" label="Tidak praktik" />
                                            @endif
                                        </td>
                                        <td class="text-[10.5px]">{{ $override->start_time ? substr($override->start_time, 0, 5).'–'.substr($override->end_time, 0, 5) : '—' }} · {{ $override->quota ?? '—' }}</td>
                                        <td class="text-[10.5px] text-muted">{{ $override->reason ?: '—' }}</td>
                                        <td class="text-right">
                                            @can('schedules.manage')
                                                <form method="POST" action="{{ route('schedules.override.destroy', $override) }}" onsubmit="return confirm('Hapus penyesuaian ini?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost btn-sm text-red-500"><x-icon name="trash" class="h-3.5 w-3.5" /></button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @can('schedules.manage')
                <div class="card card-pad">
                    <h2 class="text-[13px] font-extrabold text-ink">Tambah penyesuaian</h2>
                    <form method="POST" action="{{ route('schedules.override.store') }}" class="mt-3 space-y-3" x-data="{ available: true }">
                        @csrf
                        <div>
                            <label class="label">Dokter</label>
                            <select name="doctor_id" class="input" required>
                                <option value="">Pilih dokter</option>
                                @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}">{{ $doctor->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Tanggal</label>
                                <input type="date" name="date" min="{{ today()->toDateString() }}" class="input" required>
                            </div>
                            <div>
                                <label class="label">Kuota</label>
                                <input type="number" name="quota" min="1" max="200" class="input" placeholder="20">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-[11.5px] font-semibold text-ink">
                            <input type="hidden" name="is_available" value="0">
                            <input type="checkbox" name="is_available" value="1" x-model="available" class="rounded border-line text-primary-600 focus:ring-primary-200">
                            Dokter tetap praktik (jadwal pengganti)
                        </label>
                        <div class="grid grid-cols-2 gap-2" x-show="available" x-cloak>
                            <div><label class="label">Mulai</label><input type="time" name="start_time" class="input"></div>
                            <div><label class="label">Selesai</label><input type="time" name="end_time" class="input"></div>
                        </div>
                        <div>
                            <label class="label">Alasan</label>
                            <input type="text" name="reason" class="input" placeholder="Cuti / jadwal pengganti">
                        </div>
                        <button class="btn-primary w-full">Simpan Penyesuaian</button>
                    </form>
                </div>
            @endcan
        </div>

        <!-- Add modal -->
        @can('schedules.manage')
            <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="addOpen = false"></div>
                <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-[15px] font-extrabold text-ink">Tambah jadwal praktik</h3>
                            <p class="text-[10.5px] font-medium text-faint">Jadwal berlaku berulang setiap minggu.</p>
                        </div>
                        <button type="button" @click="addOpen = false" class="text-faint hover:text-ink" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <form method="POST" action="{{ route('schedules.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="label">Dokter</label>
                            <select name="doctor_id" class="input" x-model="edit.doctor_id" required>
                                <option value="">Pilih dokter</option>
                                @foreach ($doctors as $doctor)
                                    <option value="{{ $doctor->id }}">{{ $doctor->user?->name }} · {{ $doctor->polyclinic?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Poli</label>
                                <select name="polyclinic_id" class="input" x-model="edit.polyclinic_id" required>
                                    <option value="">Pilih poli</option>
                                    @foreach ($polyclinics as $poly)
                                        <option value="{{ $poly->id }}">{{ $poly->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Hari</label>
                                <select name="day_of_week" class="input" x-model="edit.day_of_week" required>
                                    @foreach ($days as $number => $name)
                                        <option value="{{ $number }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="label">Mulai</label><input type="time" name="start_time" class="input" x-model="edit.start_time" required></div>
                            <div><label class="label">Selesai</label><input type="time" name="end_time" class="input" x-model="edit.end_time" required></div>
                            <div><label class="label">Kuota</label><input type="number" name="quota" min="1" max="200" class="input" x-model="edit.quota" required></div>
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" class="btn-secondary" @click="addOpen = false">Batal</button>
                            <button class="btn-primary">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Edit modal -->
            <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="editOpen = false"></div>
                <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-[15px] font-extrabold text-ink">Edit jadwal praktik</h3>
                            <p class="text-[10.5px] font-medium text-faint">Perubahan berlaku untuk jadwal berulang.</p>
                        </div>
                        <button type="button" @click="editOpen = false" class="text-faint hover:text-ink" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <form method="POST" :action="'{{ url('/jadwal-dokter') }}/' + edit.id" class="mt-4 space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="label">Poli</label>
                                <select name="polyclinic_id" class="input" x-model="edit.polyclinic_id" required>
                                    @foreach ($polyclinics as $poly)
                                        <option value="{{ $poly->id }}">{{ $poly->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Hari</label>
                                <select name="day_of_week" class="input" x-model="edit.day_of_week" required>
                                    @foreach ($days as $number => $name)
                                        <option value="{{ $number }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="label">Mulai</label><input type="time" name="start_time" class="input" x-model="edit.start_time" required></div>
                            <div><label class="label">Selesai</label><input type="time" name="end_time" class="input" x-model="edit.end_time" required></div>
                            <div><label class="label">Kuota</label><input type="number" name="quota" min="1" max="200" class="input" x-model="edit.quota" required></div>
                        </div>
                        <label class="flex items-center gap-2 text-[11.5px] font-semibold text-ink">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary-600 focus:ring-primary-200" x-model="edit.is_active">
                            Jadwal aktif
                        </label>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button" class="btn-secondary" @click="editOpen = false">Batal</button>
                            <button class="btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>