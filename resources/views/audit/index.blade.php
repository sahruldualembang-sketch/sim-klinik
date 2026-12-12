<x-app-layout>
    <x-slot name="title">Audit Aktivitas</x-slot>

    <x-page-header title="Audit & Riwayat Aktivitas" subtitle="Jejak audit otomatis untuk login, akses rekam medis, dan perubahan data penting." />

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Aktivitas hari ini" :value="$stats['today']" icon="activity" hint="tercatat hari ini" />
        <x-stat-card label="Pengguna aktif" :value="$stats['users']" icon="users" hint="30 hari terakhir" />
        <x-stat-card label="Modul" :value="$stats['modules']" icon="database" hint="jenis log" />
        <x-stat-card label="Total entri" :value="$stats['total']" icon="file" hint="seluruh audit" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('audit.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[200px] flex-1">
                <label class="label">Cari deskripsi</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Deskripsi aktivitas…">
                </div>
            </div>
            <div>
                <label class="label">Modul</label>
                <select name="log_name" class="input w-[170px]">
                    <option value="">Semua modul</option>
                    @foreach ($logNames as $logName)
                        <option value="{{ $logName }}" @selected(request('log_name') === $logName)>{{ ucfirst(str_replace('-', ' ', $logName)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Pengguna</label>
                <select name="user_id" class="input w-[170px]">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Dari</label>
                <input type="date" name="from" value="{{ request('from') }}" class="input w-[150px]">
            </div>
            <div>
                <label class="label">Sampai</label>
                <input type="date" name="to" value="{{ request('to') }}" class="input w-[150px]">
            </div>
            <button class="btn-primary">Filter</button>
            <a href="{{ route('audit.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($activities->isEmpty())
            <x-empty-state title="Belum ada aktivitas" description="Aktivitas akan tercatat otomatis saat pengguna menggunakan aplikasi." icon="activity" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Modul</th><th>Deskripsi</th><th>Objek</th><th>IP</th><th class="text-right">Detail</th></tr></thead>
                    @foreach ($activities as $activity)
                        @php
                            $changes = $activity->attribute_changes?->toArray() ?? [];
                            $properties = $activity->properties?->toArray() ?? [];
                            $hasChanges = ! empty($changes['attributes'] ?? []);
                        @endphp
                        <tbody x-data="{ open: false }">
                            <tr>
                                <td>
                                    <p class="text-[10.5px] font-bold">{{ $activity->created_at?->format('d/m/Y') }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $activity->created_at?->format('H:i:s') }}</p>
                                </td>
                                <td>
                                    <p class="text-[10.5px] font-semibold">{{ $activity->causer?->name ?? 'Sistem' }}</p>
                                    <p class="text-[9px] font-medium text-faint">{{ $activity->event ?: '—' }}</p>
                                </td>
                                <td><span class="badge bg-[#f4f5fa] text-muted">{{ ucfirst(str_replace('-', ' ', $activity->log_name ?? 'default')) }}</span></td>
                                <td class="max-w-[260px] text-[10.5px] font-medium">{{ $activity->description }}</td>
                                <td class="max-w-[160px]">
                                    @if ($activity->subject)
                                        <p class="truncate text-[10px] font-semibold">{{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</p>
                                    @else
                                        <span class="text-[10px] text-faint">—</span>
                                    @endif
                                </td>
                                <td class="text-[9.5px] text-faint">{{ $properties['ip'] ?? '—' }}</td>
                                <td class="text-right">
                                    @if ($hasChanges)
                                        <button type="button" class="btn-ghost btn-sm" @click="open = !open">
                                            <span x-text="open ? 'Tutup' : 'Lihat'"></span>
                                        </button>
                                    @else
                                        <span class="text-[9.5px] text-faint">—</span>
                                    @endif
                                </td>
                            </tr>
                            @if ($hasChanges)
                                <tr x-show="open" x-cloak class="bg-[#fafbfe]">
                                    <td colspan="7" class="px-4 py-3">
                                        <div class="overflow-hidden rounded-xl border border-line bg-white">
                                            <table class="w-full text-left">
                                                <thead class="bg-[#fafbfe]"><tr><th class="px-3 py-2 text-[8.5px] font-bold uppercase tracking-wider text-faint">Field</th><th class="px-3 py-2 text-[8.5px] font-bold uppercase tracking-wider text-faint">Nilai lama</th><th class="px-3 py-2 text-[8.5px] font-bold uppercase tracking-wider text-faint">Nilai baru</th></tr></thead>
                                                <tbody>
                                                    @foreach (($changes['attributes'] ?? []) as $field => $newValue)
                                                        @php
                                                            $oldValue = $changes['old'][$field] ?? '—';
                                                            $oldDisplay = is_array($oldValue) ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : (string) $oldValue;
                                                            $newDisplay = is_array($newValue) ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : (string) $newValue;
                                                        @endphp
                                                        <tr class="border-t border-line">
                                                            <td class="px-3 py-1.5 text-[9.5px] font-bold">{{ $field }}</td>
                                                            <td class="max-w-[260px] break-words px-3 py-1.5 text-[9.5px] text-red-500">{{ \Illuminate\Support\Str::limit($oldDisplay, 120) }}</td>
                                                            <td class="max-w-[260px] break-words px-3 py-1.5 text-[9.5px] font-semibold text-emerald-700">{{ \Illuminate\Support\Str::limit($newDisplay, 120) }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $activities->links() }}</div>
        @endif
    </div>
</x-app-layout>