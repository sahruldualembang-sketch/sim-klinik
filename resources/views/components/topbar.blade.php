@php
    use App\Models\Prescription;
    use App\Models\SupportingRequest;
    use App\Models\Visit;

    $user = auth()->user();
    $role = $user?->getRoleNames()->first();
    $roleLabel = match ($role) {
        'admin' => 'Administrator',
        'pendaftaran' => 'Pendaftaran',
        'perawat' => 'Perawat',
        'dokter' => 'Dokter',
        'kasir' => 'Kasir',
        'farmasi' => 'Petugas Farmasi',
        'pemilik' => 'Pemilik Klinik',
        default => 'Pengguna',
    };

    $activeQueue = Visit::query()->whereDate('visit_date', today())
        ->whereIn('status', ['menunggu', 'dipanggil', 'diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran'])
        ->count();
    $pendingPrescriptions = Prescription::query()->where('status', 'menunggu')->count();
    $pendingSupporting = SupportingRequest::query()->where('status', 'menunggu')->count();
    $notificationCount = $activeQueue + $pendingPrescriptions + $pendingSupporting;
@endphp

<header class="flex items-center gap-3">
    <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-full border border-line bg-white text-ink lg:hidden" @click="sidebarOpen = true" aria-label="Buka navigasi">
        <x-icon name="menu" class="h-5 w-5" />
    </button>

    <div class="hidden min-w-0 flex-1 items-center gap-3 sm:flex">
        <form action="{{ route('patients.index') }}" method="GET" class="relative w-full max-w-[330px]" role="search">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint">
                <x-icon name="search" class="h-[17px] w-[17px]" />
            </span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari pasien, No. RM, NIK…"
                   class="h-11 w-full rounded-full border border-line bg-white pl-10 pr-4 text-[12px] font-medium text-ink placeholder:text-faint focus:border-primary-300 focus:ring-2 focus:ring-primary-100"
                   aria-label="Cari pasien">
        </form>

        <span class="hidden items-center gap-2 rounded-full border border-line bg-white px-3.5 py-2.5 text-[11px] font-bold text-muted xl:flex">
            <x-icon name="calendar" class="h-3.5 w-3.5 text-primary-500" />
            {{ now()->locale('id')->translatedFormat('l, j F Y') }}
        </span>
    </div>

    <div class="ml-auto flex items-center gap-2">
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="relative grid h-11 w-11 place-items-center rounded-full border border-line bg-white text-ink transition hover:border-primary-200 hover:text-primary-600" @click="open = ! open" :aria-expanded="open" aria-label="Notifikasi">
                <x-icon name="bell" class="h-[18px] w-[18px]" />
                @if ($notificationCount > 0)
                    <span class="absolute right-2.5 top-2.5 h-2 w-2 rounded-full bg-danger ring-2 ring-white"></span>
                @endif
            </button>
            <div x-show="open" x-cloak x-transition.origin.top.right class="dropdown-panel w-[290px]" role="menu">
                <div class="flex items-center justify-between px-3 py-2">
                    <p class="text-[12px] font-extrabold text-ink">Notifikasi</p>
                    <span class="badge bg-primary-50 text-primary-700">{{ $notificationCount }} baru</span>
                </div>
                <div class="space-y-0.5">
                    <a href="{{ route('queues.index') }}" class="menu-item">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-amber-50 text-amber-500"><x-icon name="queue" class="h-3.5 w-3.5" /></span>
                        <span class="flex-1">Antrean aktif</span>
                        <span class="text-[11px] font-extrabold text-ink">{{ $activeQueue }}</span>
                    </a>
                    <a href="{{ route('prescriptions.index', ['status' => 'menunggu']) }}" class="menu-item">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-50 text-emerald-500"><x-icon name="pill" class="h-3.5 w-3.5" /></span>
                        <span class="flex-1">Resep menunggu</span>
                        <span class="text-[11px] font-extrabold text-ink">{{ $pendingPrescriptions }}</span>
                    </a>
                    <a href="{{ route('supporting.index', ['status' => 'menunggu']) }}" class="menu-item">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-blue-50 text-blue-500"><x-icon name="flask" class="h-3.5 w-3.5" /></span>
                        <span class="flex-1">Permintaan penunjang</span>
                        <span class="text-[11px] font-extrabold text-ink">{{ $pendingSupporting }}</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button type="button" class="flex items-center gap-2.5 rounded-full border border-line bg-white py-1.5 pl-1.5 pr-3 transition hover:border-primary-200" @click="open = ! open" :aria-expanded="open">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-primary-500 to-primary-700 text-[11px] font-extrabold text-white">
                    {{ strtoupper(substr($user->name ?? 'U', 0, 2)) }}
                </span>
                <span class="hidden text-left leading-tight md:block">
                    <span class="block max-w-[130px] truncate text-[11.5px] font-extrabold text-ink">{{ $user->name ?? 'Pengguna' }}</span>
                    <span class="block text-[9.5px] font-bold uppercase tracking-wide text-faint">{{ $roleLabel }}</span>
                </span>
                <x-icon name="chevron-down" class="hidden h-3.5 w-3.5 text-faint md:block" />
            </button>
            <div x-show="open" x-cloak x-transition.origin.top.right class="dropdown-panel" role="menu">
                <div class="px-3 py-2">
                    <p class="text-[12px] font-extrabold text-ink">{{ $user->name }}</p>
                    <p class="truncate text-[10.5px] font-medium text-muted">{{ $user->email }}</p>
                </div>
                <div class="divider my-1"></div>
                <a href="{{ route('profile.edit') }}" class="menu-item"><x-icon name="user" class="h-3.5 w-3.5" /> Profil saya</a>
                @can('settings.view')
                    <a href="{{ route('settings.edit') }}" class="menu-item"><x-icon name="settings" class="h-3.5 w-3.5" /> Pengaturan klinik</a>
                @endcan
                <div class="divider my-1"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu-item text-red-500 hover:bg-red-50 hover:text-red-600"><x-icon name="logout" class="h-3.5 w-3.5" /> Keluar</button>
                </form>
            </div>
        </div>
    </div>
</header>