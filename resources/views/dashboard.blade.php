<x-app-layout>
    <x-slot name="title">Ringkasan Klinik</x-slot>

    @php
        $donut = 'conic-gradient(';
        $acc = 0;
        foreach ($polyStats as $stat) {
            $donut .= $stat['color'].' '.$acc.'% '.($acc + $stat['percent']).'%, ';
            $acc += $stat['percent'];
        }
        if ($acc < 100) {
            $donut .= '#eef0f7 '.$acc.'% 100%';
        }
        $donut = rtrim($donut, ', ').')';

        $positions = [
            ['left' => '6%', 'top' => '26px', 'size' => 82],
            ['left' => '33%', 'top' => '8px', 'size' => 62],
            ['left' => '56%', 'top' => '38px', 'size' => 72],
            ['left' => '74%', 'top' => '12px', 'size' => 54],
            ['left' => '18%', 'top' => '72px', 'size' => 44],
            ['left' => '62%', 'top' => '82px', 'size' => 38],
        ];
        $bubbleColors = ['#4f46e5', '#8b8cf8', '#c7cbff', '#22c55e', '#a5a9ff', '#e0e3ff'];
    @endphp

    <x-page-header title="Ringkasan Klinik" :subtitle="now()->locale('id')->translatedFormat('l, j F Y').' · Data operasional hari ini'">
        <x-slot name="actions">
            @can('queues.view')
                <a href="{{ route('queues.index') }}" class="chip">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Antrean real-time
                </a>
            @endcan
            @can('registrations.create')
                <a href="{{ route('registrations.create') }}" class="btn-primary">
                    <x-icon name="plus" class="h-4 w-4" />
                    Pendaftaran Baru
                </a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="space-y-4 xl:col-span-8">
            <!-- Stat cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-stat-card
                    label="Kunjungan hari ini"
                    :value="$visitsToday"
                    :variant="'primary'"
                    icon="queue"
                    :trend="($visitChange >= 0 ? '+' : '').number_format($visitChange, 1, ',', '.').'%'"
                    :trend-type="$visitChange >= 0 ? 'up' : 'down'"
                    hint="dibanding kemarin"
                />
                <x-stat-card
                    label="Antrean aktif"
                    :value="$activeQueue"
                    icon="activity"
                    :trend="$completedToday.' selesai'"
                    trend-type="up"
                    hint="pasien sedang dalam alur layanan"
                />
                @if ($showFinance)
                <x-stat-card
                    label="Pendapatan hari ini"
                    :value="'Rp '.number_format($revenueToday / 1000000, 1, ',', '.') . ' jt'"
                    icon="wallet"
                    :trend="($revenueChange >= 0 ? '+' : '').number_format($revenueChange, 1, ',', '.').'%'"
                    :trend-type="$revenueChange >= 0 ? 'up' : 'down'"
                    hint="pembayaran tercatat hari ini"
                />
                <x-stat-card
                    label="Tagihan lunas"
                    :value="$paymentSummary['paid'].' / '.($paymentSummary['paid'] + $paymentSummary['unpaid'])"
                    icon="receipt"
                    :trend="$paymentSummary['unpaid'].' belum'"
                    trend-type="down"
                    hint="dari total tagihan hari ini"
                />
                @endif
            </div>

            <!-- Visit trend -->
            <div class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Tren kunjungan</h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">Jumlah kunjungan dan penyelesaian layanan.</p>
                    </div>
                    <span class="chip">
                        <x-icon name="calendar" class="h-3 w-3" />
                        7 hari terakhir
                    </span>
                </div>

                <div class="mt-5 flex gap-4">
                    <div class="flex h-[214px] flex-col justify-between pb-6 text-[9px] font-bold text-faint">
                        @for ($i = 4; $i >= 0; $i--)
                            <span>{{ (int) round($trendMax * ($i / 4)) }}</span>
                        @endfor
                    </div>

                    <div class="relative min-w-0 flex-1">
                        <div class="pointer-events-none absolute inset-x-0 top-0 flex h-[190px] flex-col justify-between">
                            @for ($i = 0; $i < 5; $i++)
                                <span class="h-px w-full bg-line"></span>
                            @endfor
                        </div>

                        <div class="relative flex h-[190px] items-end gap-2 sm:gap-4">
                            @foreach ($trend as $index => $day)
                                <div class="group relative flex h-full flex-1 items-end justify-center gap-1 sm:gap-1.5"
                                     x-data="{ hover: false }" @mouseenter="hover = true" @mouseleave="hover = false">
                                    <div class="relative w-full max-w-[13px] rounded-t-md bg-primary-100 transition-all duration-300 group-hover:bg-primary-200"
                                         style="height: {{ max(3, round($day['completed'] / $trendMax * 100)) }}%"></div>
                                    <div class="relative w-full max-w-[13px] rounded-t-md bg-primary-600 transition-all duration-300 group-hover:bg-primary-700"
                                         style="height: {{ max(3, round($day['visits'] / $trendMax * 100)) }}%"></div>

                                    <div x-show="hover" x-cloak x-transition.opacity
                                         class="absolute -top-1 left-1/2 z-20 w-[142px] -translate-x-1/2 -translate-y-full rounded-xl bg-navy px-3 py-2.5 text-left text-white shadow-float">
                                        <p class="text-[9px] font-bold uppercase tracking-wider text-white/45">{{ $day['full'] }}</p>
                                        <div class="mt-1.5 flex items-center justify-between text-[10px] font-semibold">
                                            <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-primary-400"></span>Kunjungan</span>
                                            <span class="font-extrabold">{{ $day['visits'] }}</span>
                                        </div>
                                        <div class="mt-1 flex items-center justify-between text-[10px] font-semibold">
                                            <span class="flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-white/30"></span>Selesai</span>
                                            <span class="font-extrabold">{{ $day['completed'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-2 flex gap-2 sm:gap-4">
                            @foreach ($trend as $day)
                                <div class="flex-1 text-center text-[9.5px] font-bold text-faint">{{ $day['label'] }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                    <div class="flex items-center gap-4 text-[10px] font-semibold text-muted">
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-primary-600"></span>Kunjungan</span>
                        <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-primary-200"></span>Selesai</span>
                    </div>
                    <span class="text-[10px] font-semibold text-muted">
                        Rata-rata <span class="font-extrabold text-ink">{{ number_format($trend->avg('visits'), 1, ',', '.') }}</span> kunjungan/hari
                    </span>
                </div>
            </div>

            <!-- Active queue -->
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 pb-3 pt-5 sm:px-6">
                    <div>
                        <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Antrean aktif</h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">Pasien yang sedang menunggu atau dilayani.</p>
                    </div>
                    @can('queues.view')
                        <a href="{{ route('queues.index') }}" class="chip hover:border-primary-200 hover:text-primary-600">
                            Lihat semua <x-icon name="chevron-right" class="h-3 w-3" />
                        </a>
                    @endcan
                </div>

                @if ($queueList->isEmpty())
                    <x-empty-state title="Tidak ada antrean aktif" description="Semua pasien hari ini sudah selesai dilayani." icon="queue" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Antrean</th>
                                    <th>Pasien</th>
                                    <th>Poli</th>
                                    <th>Status</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($queueList as $visit)
                                    <tr>
                                        <td>
                                            <span class="flex items-center gap-2">
                                                <span class="inline-flex h-8 min-w-[48px] items-center justify-center whitespace-nowrap rounded-lg bg-primary-50 px-2 text-[10px] font-extrabold text-primary-700">{{ $visit->queue_code }}</span>
                                                <span class="text-[10px] font-semibold text-faint">{{ $visit->polyclinic?->code }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            <p class="text-[12px] font-bold text-ink">{{ $visit->patient?->name }}</p>
                                            <p class="text-[10px] font-medium text-faint">{{ $visit->patient?->no_rm }}</p>
                                        </td>
                                        <td class="text-[11.5px]">{{ $visit->polyclinic?->name }}</td>
                                        <td><x-badge :status="$visit->status" /></td>
                                        <td class="text-right">
                                            @if ($visit->status === 'menunggu')
                                                @can('queues.manage')
                                                    <form method="POST" action="{{ route('queues.call', $visit) }}" class="inline">
                                                        @csrf
                                                        <button class="btn-soft btn-sm">Panggil</button>
                                                    </form>
                                                @endcan
                                            @else
                                                @can('medical-records.view')
                                                    <a href="{{ route('medical-records.show', $visit) }}" class="btn-secondary btn-sm">Detail</a>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4 xl:col-span-4">
            <!-- Polyclinic statistic -->
            <div class="card card-pad">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Statistik poli</h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">Distribusi kunjungan hari ini.</p>
                    </div>
                    <span class="chip">Hari ini</span>
                </div>

                <div class="mt-5 flex items-center justify-center">
                    <div class="relative grid h-[170px] w-[170px] place-items-center rounded-full" style="background: {{ $donut }}">
                        <div class="grid h-[118px] w-[118px] place-items-center rounded-full bg-white text-center">
                            <div>
                                <p class="text-[28px] font-extrabold leading-none tracking-[-0.04em]">{{ $visitsToday }}</p>
                                <p class="mt-1 text-[9px] font-bold uppercase tracking-widest text-faint">Kunjungan</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 space-y-2.5">
                    @forelse ($polyStats as $stat)
                        <div class="flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $stat['color'] }}"></span>
                            <span class="min-w-0 flex-1 truncate text-[11.5px] font-semibold text-ink/80">{{ $stat['name'] }}</span>
                            <span class="text-[11.5px] font-extrabold text-ink">{{ $stat['count'] }}</span>
                            <span class="badge bg-[#f4f5fa] text-muted">{{ number_format($stat['percent'], 0) }}%</span>
                        </div>
                    @empty
                        <p class="text-center text-[11px] font-medium text-muted">Belum ada kunjungan hari ini.</p>
                    @endforelse
                </div>
            </div>

            <!-- Patient growth -->
            <div class="card card-pad">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Pertumbuhan pasien</h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">Pasien baru 6 bulan terakhir.</p>
                    </div>
                    <span class="chip">{{ $newPatientsMonth }} bulan ini</span>
                </div>

                <div class="mt-4 flex items-end justify-between">
                    <div>
                        <p class="text-[30px] font-extrabold leading-none tracking-[-0.04em]">{{ $patientsTotal }}</p>
                        <p class="mt-1 text-[10px] font-semibold text-faint">total pasien terdaftar</p>
                    </div>
                    <span class="badge bg-emerald-50 text-emerald-600">
                        <x-icon name="arrow-up-right" class="h-2.5 w-2.5" />
                        {{ $growth['new_total'] }} pasien baru
                    </span>
                </div>

                <div class="relative mt-3 h-[118px]">
                    @foreach ($growth['months'] as $index => $month)
                        @php
                            $position = $positions[$index] ?? ['left' => '0%', 'top' => '0px'];
                            $size = $position['size'];
                            $color = $bubbleColors[$index] ?? '#4f46e5';
                            $light = in_array($index, [2, 5], true);
                        @endphp
                        <div class="absolute grid place-items-center rounded-full border-4 border-white shadow-sm transition-transform hover:z-10 hover:scale-110"
                             style="left: {{ $position['left'] }}; top: {{ $position['top'] }}; width: {{ $size }}px; height: {{ $size }}px; background: {{ $color }};"
                             title="{{ $month['month'] }}: {{ $month['count'] }} pasien baru">
                            <span class="text-[11px] font-extrabold {{ $light ? 'text-primary-700' : 'text-white' }}">{{ $month['count'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-2 flex justify-between text-[8.5px] font-bold uppercase tracking-wider text-faint">
                    @foreach ($growth['months'] as $month)
                        <span class="flex-1 text-center">{{ $month['label'] }}</span>
                    @endforeach
                </div>
            </div>

            <!-- Today schedules -->
            <div class="card card-pad">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Jadwal dokter</h2>
                        <p class="mt-0.5 text-[11px] font-medium text-muted">Praktik hari ini.</p>
                    </div>
                    <x-icon name="calendar-check" class="h-4 w-4 text-primary-500" />
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($schedules->take(4) as $schedule)
                        <div>
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-50 text-[9px] font-extrabold text-primary-700">
                                    {{ initials($schedule['doctor']) }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[11.5px] font-bold text-ink">{{ $schedule['doctor'] }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $schedule['polyclinic'] }} · {{ $schedule['time'] }}</p>
                                </div>
                                <span class="text-[10px] font-extrabold text-ink">{{ $schedule['booked'] }}/{{ $schedule['quota'] }}</span>
                            </div>
                            <div class="ml-[42px] mt-1.5 h-1 overflow-hidden rounded-full bg-[#f0f1f7]">
                                <div class="h-full rounded-full {{ $schedule['percent'] >= 90 ? 'bg-danger' : 'bg-primary-500' }}" style="width: {{ $schedule['percent'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-3 text-center text-[11px] font-medium text-muted">Tidak ada jadwal praktik hari ini.</p>
                    @endforelse
                </div>

                @can('schedules.view')
                    <a href="{{ route('schedules.index') }}" class="mt-4 flex items-center justify-center gap-1.5 rounded-xl border border-line py-2 text-[11px] font-bold text-muted transition hover:border-primary-200 hover:text-primary-600">
                        Lihat semua jadwal <x-icon name="chevron-right" class="h-3 w-3" />
                    </a>
                @endcan
            </div>

            @can('audit.view')
                <!-- Recent activity -->
                <div class="card card-pad">
                    <div class="flex items-start justify-between">
                        <div>
                            <h2 class="text-[15px] font-extrabold tracking-[-0.02em] text-ink">Aktivitas terbaru</h2>
                            <p class="mt-0.5 text-[11px] font-medium text-muted">Jejak audit sistem.</p>
                        </div>
                        <x-icon name="activity" class="h-4 w-4 text-primary-500" />
                    </div>

                    <div class="mt-4 space-y-3.5">
                        @forelse ($recentActivities as $activity)
                            <div class="flex gap-2.5">
                                <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-[#f4f5fa] text-muted">
                                    <x-icon name="activity" class="h-3 w-3" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11px] font-semibold leading-snug text-ink/85">{{ $activity->description }}</p>
                                    <p class="mt-0.5 text-[9.5px] font-medium text-faint">
                                        {{ $activity->causer?->name ?? 'Sistem' }} · {{ $activity->created_at?->diffForHumans() }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="py-3 text-center text-[11px] font-medium text-muted">Belum ada aktivitas.</p>
                        @endforelse
                    </div>

                    <a href="{{ route('audit.index') }}" class="mt-4 flex items-center justify-center gap-1.5 rounded-xl border border-line py-2 text-[11px] font-bold text-muted transition hover:border-primary-200 hover:text-primary-600">
                        Buka audit aktivitas <x-icon name="chevron-right" class="h-3 w-3" />
                    </a>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>