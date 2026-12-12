<x-app-layout>
    <x-slot name="title">Pengguna & Hak Akses</x-slot>

    <x-page-header title="Pengguna & Hak Akses" subtitle="Kelola akun staf klinik dan peran yang melekat pada setiap pengguna.">
        <x-slot name="actions">
            @can('roles.manage')
                <a href="{{ route('roles.index') }}" class="btn-secondary"><x-icon name="shield" class="h-4 w-4" /> Matriks Hak Akses</a>
            @endcan
            @can('users.manage')
                <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total pengguna" :value="$stats['total']" icon="users" hint="seluruh akun" />
        <x-stat-card label="Aktif" :value="$stats['active']" icon="check" hint="dapat login" />
        <x-stat-card label="Dokter" :value="$stats['doctors']" icon="stethoscope" hint="akun tenaga medis" />
        <x-stat-card label="Administrator" :value="$stats['admins']" icon="shield" hint="akses penuh" />
    </div>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div class="min-w-[220px] flex-1">
                <label for="q" class="label">Cari pengguna</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="Nama atau email…">
                </div>
            </div>
            <div>
                <label for="role" class="label">Peran</label>
                <select id="role" name="role" class="input w-[180px]">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(request('role') === $role->name)>{{ role_label($role->name) }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
            <a href="{{ route('users.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Pengguna</th><th>Kontak</th><th>Peran</th><th>Status</th><th>Bergabung</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-[10px] font-extrabold text-white">{{ initials($user->name) }}</span>
                                    <div class="min-w-0">
                                        <p class="truncate text-[11.5px] font-bold text-ink">{{ $user->name }}
                                            @if ($user->id === auth()->id())<span class="badge ml-1 bg-primary-50 text-primary-700">Anda</span>@endif
                                        </p>
                                        <p class="truncate text-[9.5px] font-medium text-faint">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-[10.5px]">{{ $user->phone ?: '—' }}</td>
                            <td>
                                @foreach ($user->roles as $role)
                                    <span class="badge bg-[#f4f5fa] text-muted">{{ role_label($role->name) }}</span>
                                @endforeach
                            </td>
                            <td>@if ($user->is_active)<x-badge status="aktif" label="Aktif" />@else<x-badge status="nonaktif" label="Nonaktif" />@endif</td>
                            <td class="text-[10.5px]">{{ $user->created_at?->format('d/m/Y') }}</td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    @can('users.manage')
                                        <a href="{{ route('users.edit', $user) }}" class="btn-secondary btn-sm">Edit</a>
                                        @if ($user->id !== auth()->id() && $user->is_active)
                                            <form method="POST" action="{{ route('users.destroy', $user) }}" data-confirm-name="{{ $user->name }}" onsubmit="return confirm('Nonaktifkan akun ' + this.dataset.confirmName + '?')">
                                                @csrf @method('DELETE')
                                                <button class="btn-ghost btn-sm text-red-500" title="Nonaktifkan"><x-icon name="lock" class="h-3.5 w-3.5" /></button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-line px-4 py-3">{{ $users->links() }}</div>
    </div>
</x-app-layout>