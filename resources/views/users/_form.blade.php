@php
    $isEdit = isset($user);
    $action = $isEdit ? route('users.update', $user) : route('users.store');
    $roleDescriptions = [
        'admin' => ['Administrator', 'Akses penuh ke seluruh modul, pengguna, pengaturan, integrasi, dan audit.'],
        'pendaftaran' => ['Pendaftaran', 'Mengelola data pasien, kunjungan, antrean, dan melihat jadwal dokter.'],
        'perawat' => ['Perawat', 'Mencatat tanda vital, tindakan pendukung, dan memantau antrean.'],
        'dokter' => ['Dokter', 'Mengisi rekam medis, diagnosis, tindakan, resep, dan permintaan penunjang.'],
        'kasir' => ['Kasir', 'Membuat tagihan, memproses pembayaran, dan mencetak kuitansi.'],
        'farmasi' => ['Petugas Farmasi', 'Menerima resep dan memperbarui status penyiapan hingga penyerahan.'],
        'pemilik' => ['Pemilik Klinik', 'Akses baca laporan, dashboard eksekutif, dan audit aktivitas.'],
    ];
@endphp

<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <form method="POST" action="{{ $action }}" class="space-y-4 xl:col-span-2">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card card-pad">
            <h2 class="text-[13.5px] font-extrabold text-ink">Informasi akun</h2>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label">Nama lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" class="input" required>
                    @error('name') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" class="input" required>
                    @error('email') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Telepon</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="input">
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Peran <span class="text-danger">*</span></label>
                    <select name="role" class="input" required>
                        <option value="">Pilih peran</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->name }}" @selected(old('role', isset($user) ? $user->getRoleNames()->first() : '') === $role->name)>{{ role_label($role->name) }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="text-[13.5px] font-extrabold text-ink">{{ $isEdit ? 'Reset kata sandi' : 'Kata sandi' }}</h2>
            <p class="text-[10.5px] font-medium text-faint">{{ $isEdit ? 'Biarkan kosong jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</p>
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Kata sandi {{ $isEdit ? '' : '*' }}</label>
                    <input type="password" name="password" class="input" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                    @error('password') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Konfirmasi kata sandi {{ $isEdit ? '' : '*' }}</label>
                    <input type="password" name="password_confirmation" class="input" autocomplete="new-password" {{ $isEdit ? '' : 'required' }}>
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <label class="flex items-center gap-2 text-[12px] font-semibold text-ink">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary-600 focus:ring-primary-200" @checked(old('is_active', $user->is_active ?? true))>
                Akun aktif dan dapat masuk ke aplikasi
            </label>
            @if ($isEdit && $user->id === auth()->id())
                <p class="mt-1.5 text-[10px] font-medium text-amber-600">Anda tidak dapat menonaktifkan atau mengubah peran akun sendiri.</p>
            @endif
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
            <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
        </div>
    </form>

    <aside class="space-y-3">
        <div class="card card-pad">
            <h3 class="text-[12.5px] font-extrabold text-ink">Peran & tanggung jawab</h3>
            <div class="mt-3 space-y-3">
                @foreach ($roleDescriptions as $key => [$label, $description])
                    <div class="rounded-lg border border-line p-2.5">
                        <p class="text-[10.5px] font-extrabold text-ink">{{ $label }}</p>
                        <p class="mt-0.5 text-[9.5px] font-medium leading-relaxed text-muted">{{ $description }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </aside>
</div>