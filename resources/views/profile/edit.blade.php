<x-app-layout>
    <x-slot name="title">Profil Saya</x-slot>

    <x-page-header title="Profil Saya" subtitle="Kelola informasi akun dan keamanan kata sandi." />

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <aside class="space-y-4">
            <div class="card card-pad text-center">
                <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-[20px] font-extrabold text-white shadow-primary">{{ initials($user->name) }}</span>
                <p class="mt-3 text-[15px] font-extrabold text-ink">{{ $user->name }}</p>
                <p class="text-[10.5px] font-semibold text-faint">{{ $user->email }}</p>
                <div class="mt-2 flex justify-center">
                    <span class="badge bg-primary-50 text-primary-700">{{ role_label($user->getRoleNames()->first()) }}</span>
                </div>
                <dl class="mt-5 space-y-2 text-left text-[10.5px]">
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Telepon</dt><dd class="font-bold">{{ $user->phone ?: '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Bergabung</dt><dd class="font-bold">{{ $user->created_at?->locale('id')->translatedFormat('j M Y') }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Status</dt><dd>@if ($user->is_active)<x-badge status="aktif" label="Aktif" />@else<x-badge status="nonaktif" label="Nonaktif" />@endif</dd></div>
                </dl>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="shield" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Keamanan akun</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Gunakan kata sandi unik minimal 8 karakter. Jangan bagikan akses akun kepada staf lain.</p>
            </div>
        </aside>

        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Informasi profil</h2>
                <p class="text-[10.5px] font-medium text-faint">Perubahan email akan memerlukan verifikasi ulang.</p>

                <form method="POST" action="{{ route('profile.update') }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Nama lengkap</label>
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required>
                            @error('name') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required>
                            @error('email') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">Telepon</label>
                            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input">
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Profil</button>
                        @if (session('status') === 'profile-updated')
                            <span class="badge bg-emerald-50 text-emerald-700">Profil diperbarui</span>
                        @endif
                    </div>
                </form>
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Ubah kata sandi</h2>
                <p class="text-[10.5px] font-medium text-faint">Minimal 8 karakter, gunakan kombinasi huruf dan angka.</p>

                <form method="POST" action="{{ route('password.update') }}" class="mt-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label">Kata sandi saat ini</label>
                            <input type="password" name="current_password" class="input" autocomplete="current-password" required>
                            @error('current_password', 'updatePassword') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">Kata sandi baru</label>
                            <input type="password" name="password" class="input" autocomplete="new-password" required>
                            @error('password', 'updatePassword') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="label">Konfirmasi kata sandi baru</label>
                            <input type="password" name="password_confirmation" class="input" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-3">
                        <button class="btn-primary"><x-icon name="lock" class="h-4 w-4" /> Ubah Kata Sandi</button>
                        @if (session('status') === 'password-updated')
                            <span class="badge bg-emerald-50 text-emerald-700">Kata sandi diperbarui</span>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>