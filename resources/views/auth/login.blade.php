<x-guest-layout>
    <div class="mb-7 flex items-center gap-2.5 lg:hidden">
        <span class="grid h-10 w-10 place-items-center rounded-[13px] bg-primary-600 text-white shadow-primary">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z" />
                <path d="M12 10.5v4M10 12.5h4" />
            </svg>
        </span>
        <div class="leading-tight">
            <p class="text-[15px] font-extrabold tracking-[-0.03em]">SIM-Klinik</p>
            <p class="text-[9px] font-bold uppercase tracking-[0.14em] text-faint">Clinic Management</p>
        </div>
    </div>

    <div>
        <h2 class="text-[26px] font-extrabold tracking-[-0.035em] text-ink">Selamat datang kembali</h2>
        <p class="mt-1.5 text-[12.5px] font-medium text-muted">Masuk dengan akun staf klinik Anda untuk melanjutkan.</p>
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-3 text-[11.5px] font-semibold text-red-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

<div x-data="{ email: @js(old('email', config('app.demo') ? 'admin@klinik.test' : '')), password: @js(config('app.demo') ? 'password' : '') }">
    <form method="POST" action="{{ route('login') }}" x-ref="loginForm" class="mt-6 space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="Alamat email" />
            <x-text-input id="email" class="w-full" type="email" name="email" x-model="email" required autofocus autocomplete="username" placeholder="nama@klinik.test" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" value="Kata sandi" />
                @if (Route::has('password.request'))
                    <a class="text-[11px] font-bold text-primary-600 hover:text-primary-700" href="{{ route('password.request') }}">Lupa sandi?</a>
                @endif
            </div>
            <x-text-input id="password" class="w-full" type="password" name="password" x-model="password" required autocomplete="current-password" placeholder="••••••••" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <label for="remember_me" class="flex items-center gap-2 text-[11.5px] font-semibold text-muted">
            <input id="remember_me" type="checkbox" class="rounded border-line text-primary-600 focus:ring-primary-200" name="remember">
            Ingat perangkat ini
        </label>

        <x-primary-button class="w-full py-3">
            Masuk ke dashboard
            <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
        </x-primary-button>
    </form>

    @if (config('app.demo'))
    <div class="mt-7">
        <div class="flex items-center gap-3">
            <span class="h-px flex-1 bg-line"></span>
            <span class="text-[9.5px] font-bold uppercase tracking-[0.14em] text-faint">Akun demo</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            @foreach ([
                ['Admin', 'admin@klinik.test'],
                ['Dokter', 'dokter@klinik.test'],
                ['Pendaftaran', 'pendaftaran@klinik.test'],
                ['Kasir', 'kasir@klinik.test'],
                ['Perawat', 'perawat@klinik.test'],
                ['Pemilik', 'pemilik@klinik.test'],
                ['Keuangan', 'keuangan@klinik.test'],
                ['Laboratorium', 'laboratorium@klinik.test'],
            ] as [$label, $demoEmail])
                <button type="button"
                        @click="email = '{{ $demoEmail }}'; password = 'password'; $nextTick(() => $refs.loginForm.requestSubmit())"
                        class="flex items-center justify-between rounded-xl border border-line bg-[#fafbfe] px-3 py-2 text-left transition hover:border-primary-200 hover:bg-primary-50"
                        aria-label="Masuk sebagai {{ $label }}">
                    <span class="text-[10.5px] font-bold text-ink">{{ $label }}</span>
                    <x-icon name="arrow-up-right" class="h-3 w-3 text-faint" />
                </button>
            @endforeach
        </div>
        <p class="mt-3 text-center text-[10px] font-medium text-faint">Klik salah satu akun untuk langsung masuk. Semua akun demo menggunakan sandi <span class="font-bold text-ink/70">password</span>.</p>
    </div>
    @endif
</div>
</x-guest-layout>