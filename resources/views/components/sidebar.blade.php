@props(['compact' => false])

@php
    $user = auth()->user();
    $role = $user?->getRoleNames()->first();
    $roleLabel = match ($role) {
        'admin' => 'Administrator',
        'pendaftaran' => 'Pendaftaran',
        'perawat' => 'Perawat',
        'dokter' => 'Dokter',
        'kasir' => 'Kasir',
        'keuangan' => 'Keuangan',
        'laboratorium' => 'Laboratorium',
        'farmasi' => 'Petugas Farmasi',
        'pemilik' => 'Pemilik Klinik',
        default => 'Pengguna',
    };
@endphp

<aside {{ $attributes->merge(['class' => 'flex w-[248px] shrink-0 flex-col rounded-shell border border-line bg-white px-3.5 pb-3.5 pt-5']) }}>
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-2.5">
        <span class="grid h-10 w-10 place-items-center rounded-[13px] bg-primary-600 text-white shadow-primary">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z" />
                <path d="M12 10.5v4M10 12.5h4" />
            </svg>
        </span>
        <span class="leading-tight">
            <span class="block text-[15px] font-extrabold tracking-[-0.03em] text-ink">SIM-Klinik</span>
            <span class="block text-[9.5px] font-bold uppercase tracking-[0.12em] text-faint">Clinic Management</span>
        </span>
    </a>

    <nav class="scrollbar-thin mt-2 flex-1 space-y-0.5 overflow-y-auto pb-3" aria-label="Navigasi utama">
        @foreach (config('navigation') as $group)
            @php
                $visibleItems = collect($group['items'])->filter(fn ($item) => $user?->can($item['permission']));
            @endphp
            @if ($visibleItems->isNotEmpty())
                <p class="nav-group-label">{{ $group['label'] }}</p>
                @foreach ($visibleItems as $item)
                    @php
                        $active = request()->routeIs($item['match']);
                        if ($active && isset($item['type'])) {
                            $active = request()->query('type', 'lab') === $item['type'];
                        }
                        $url = route($item['route'], $item['params'] ?? []);
                    @endphp
                    <a href="{{ $url }}" @class(['sidebar-link', 'sidebar-link-active' => $active]) @if ($active) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0" />
                        <span class="truncate">{{ $item['label'] }}</span>
                        @if ($active)
                            <span class="ml-auto h-1.5 w-1.5 rounded-full bg-white/80"></span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>

    @unless ($compact)
        <div class="mt-2 flex items-center gap-2.5 rounded-2xl bg-navy px-3 py-2.5 text-white">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white/10 text-emerald-400">
                <x-icon name="monitor" class="h-4 w-4" />
            </span>
            <div class="min-w-0 flex-1 leading-tight">
                <p class="text-[10.5px] font-bold">Layar antrean</p>
                <p class="text-[8.5px] font-semibold text-white/40">Ruang tunggu klinik</p>
            </div>
            <a href="{{ route('queues.display') }}" target="_blank" class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-primary-600 text-white transition hover:bg-primary-500" title="Buka layar antrean" aria-label="Buka layar antrean">
                <x-icon name="external" class="h-3.5 w-3.5" />
            </a>
        </div>

        <div class="mt-2 flex items-center gap-2.5 rounded-2xl border border-line bg-[#fafbfe] p-2">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-100 text-[11px] font-extrabold text-primary-700">
                {{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}
            </span>
            <div class="min-w-0 flex-1 leading-tight">
                <p class="truncate text-[11.5px] font-bold text-ink">{{ $user->name ?? 'Pengguna' }}</p>
                <p class="truncate text-[10px] font-semibold text-muted">{{ $roleLabel }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="grid h-7 w-7 place-items-center rounded-lg text-faint transition hover:bg-red-50 hover:text-red-500" title="Keluar" aria-label="Keluar">
                    <x-icon name="logout" class="h-3.5 w-3.5" />
                </button>
            </form>
        </div>
    @endunless
</aside>