<x-app-layout>
    <x-slot name="title">Hak Akses</x-slot>

    @php
        $order = ['admin', 'pendaftaran', 'perawat', 'dokter', 'kasir', 'pemilik'];
        $sortedRoles = $roles->sortBy(fn ($role) => array_search($role->name, $order, true) === false ? 99 : array_search($role->name, $order, true));
        $actionLabels = [
            'view' => 'Lihat', 'viewAny' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah',
            'delete' => 'Hapus', 'manage' => 'Kelola', 'dispense' => 'Serahkan', 'verify' => 'Verifikasi',
            'export' => 'Ekspor', 'pay' => 'Pembayaran',
        ];
    @endphp

    <x-page-header title="Matriks Hak Akses" subtitle="Atur izin setiap peran. Perubahan berlaku langsung setelah disimpan.">
        <x-slot name="actions">
            @can('users.view')
                <a href="{{ route('users.index') }}" class="btn-secondary"><x-icon name="users" class="h-4 w-4" /> Pengguna</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
        <p class="text-[11px] font-semibold leading-relaxed text-amber-800">
            <strong>Prinsip least privilege.</strong> Berikan hanya izin yang benar-benar dibutuhkan. Peran Administrator selalu memiliki seluruh izin dan tidak dapat dikurangi.
        </p>
    </div>

    <div x-data="{ active: '{{ $sortedRoles->first()?->name }}' }" class="grid grid-cols-1 gap-4 xl:grid-cols-4">
        <div class="card p-2 xl:col-span-1">
            <p class="px-3 pb-1 pt-2 text-[9px] font-bold uppercase tracking-[0.14em] text-faint">Peran</p>
            <div class="space-y-1">
                @foreach ($sortedRoles as $role)
                    <button type="button" @click="active = '{{ $role->name }}'"
                            :class="active === '{{ $role->name }}' ? 'bg-primary-50 text-primary-700' : 'text-muted hover:bg-[#fafbfe]'"
                            class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-left transition">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-white text-[9px] font-extrabold text-primary-700 shadow-sm">{{ strtoupper(substr($role->name, 0, 2)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[11.5px] font-extrabold">{{ role_label($role->name) }}</span>
                            <span class="block text-[9px] font-semibold text-faint">{{ $role->users_count }} pengguna · {{ $role->permissions->count() }} izin</span>
                        </span>
                        <x-icon name="chevron-right" class="h-3 w-3" />
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-4 xl:col-span-3">
            @foreach ($sortedRoles as $role)
                <div x-show="active === '{{ $role->name }}'" x-cloak class="card card-pad">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-[15px] font-extrabold text-ink">{{ role_label($role->name) }}</h2>
                            <p class="text-[10.5px] font-medium text-faint">{{ $role->name }} · {{ $role->users_count }} pengguna</p>
                        </div>
                        <span class="badge bg-primary-50 text-primary-700">{{ $role->permissions->count() }} izin aktif</span>
                    </div>

                    @if ($role->name === 'admin')
                        <div class="mt-4 rounded-xl border border-primary-100 bg-primary-50 px-4 py-3 text-[11px] font-semibold text-primary-800">
                            Administrator memiliki akses penuh ke seluruh modul secara permanen. Izin tidak dapat dikurangi untuk mencegah terkuncinya sistem.
                        </div>
                        <div class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($groups as $prefix => $permissions)
                                <div class="rounded-xl border border-line p-3">
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-primary-700">{{ $labels[$prefix] ?? $prefix }}</p>
                                    <p class="mt-1 text-[9.5px] font-medium leading-relaxed text-muted">{{ $permissions->count() }} izin aktif</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <form method="POST" action="{{ route('roles.update', $role) }}" class="mt-4">
                            @csrf
                            @method('PUT')
                            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($groups as $prefix => $permissions)
                                    <div class="rounded-xl border border-line p-3">
                                        <p class="mb-2 text-[10px] font-extrabold uppercase tracking-wider text-primary-700">{{ $labels[$prefix] ?? $prefix }}</p>
                                        <div class="space-y-1.5">
                                            @foreach ($permissions as $permission)
                                                @php $action = explode('.', $permission->name)[1] ?? $permission->name; @endphp
                                                <label class="flex items-center gap-2 text-[10.5px] font-semibold text-ink/80">
                                                    <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                                           class="rounded border-line text-primary-600 focus:ring-primary-200"
                                                           @checked($role->permissions->contains('name', $permission->name))>
                                                    {{ $actionLabels[$action] ?? ucfirst($action) }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Izin {{ role_label($role->name) }}</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>