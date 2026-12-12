<x-app-layout>
    <x-slot name="title">Laporan</x-slot>

    @php
        $typeLabels = ['visits' => 'Kunjungan', 'revenue' => 'Pendapatan', 'services' => 'Layanan', 'finance' => 'Keuangan'];
        $maxDaily = max(1, collect($daily)->max('visits'));
        $maxRevenue = max(1, collect($daily)->max('revenue'));
    @endphp

    <x-page-header title="Laporan Operasional" :subtitle="$from->locale('id')->translatedFormat('j M Y').' – '.$to->locale('id')->translatedFormat('j M Y')">
        <x-slot name="actions">
            @can('reports.export')
                <a href="{{ route('reports.pdf', request()->query()) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> PDF</a>
                <a href="{{ route('reports.excel', request()->query()) }}" class="btn-primary"><x-icon name="download" class="h-4 w-4" /> Excel</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-2.5">
            <input type="hidden" name="type" value="{{ $type }}">
            <div>
                <label for="from" class="label">Dari tanggal</label>
                <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="input w-[160px]">
            </div>
            <div>
                <label for="to" class="label">Sampai tanggal</label>
                <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="input w-[160px]">
            </div>
            <div>
                <label for="polyclinic_id" class="label">Poli</label>
                <select id="polyclinic_id" name="polyclinic_id" class="input w-[160px]">
                    <option value="">Semua poli</option>
                    @foreach ($polyclinics as $poly)
                        <option value="{{ $poly->id }}" @selected((string) $filters['polyclinic_id'] === (string) $poly->id)>{{ $poly->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doctor_id" class="label">Dokter</label>
                <select id="doctor_id" name="doctor_id" class="input w-[200px]">
                    <option value="">Semua dokter</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected((string) $filters['doctor_id'] === (string) $doctor->id)>{{ $doctor->user?->name }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            <a href="{{ route('reports.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total kunjungan" :value="$summary['visits']" icon="queue" :hint="$summary['completed'].' selesai · '.$summary['cancelled'].' batal'" variant="primary" />
        <x-stat-card label="Pendapatan" :value="rupiah($summary['revenue'])" icon="wallet" :hint="'rata-rata '.rupiah($summary['average_revenue']).'/kunjungan'" />
        <x-stat-card label="Tagihan terbit" :value="rupiah($summary['invoice_total'])" icon="receipt" :hint="$summary['paid_invoices'].' tagihan lunas'" />
        <x-stat-card label="Sisa tagihan" :value="rupiah($summary['outstanding'])" icon="clock" :hint="'tingkat selesai '.$summary['completion_rate'].'%'" />
    </div>

    <div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-12">
        <div class="card card-pad xl:col-span-8">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-[14px] font-extrabold text-ink">Tren harian</h2>
                    <p class="text-[10.5px] font-medium text-faint">Jumlah kunjungan dan pendapatan per hari.</p>
                </div>
                <div class="flex items-center gap-3 text-[9.5px] font-semibold text-muted">
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-primary-600"></span>Kunjungan</span>
                    <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Pendapatan</span>
                </div>
            </div>

            <div class="mt-5 flex h-[190px] items-end gap-[3px] overflow-hidden">
                @foreach ($daily as $day)
                    <div class="group relative flex h-full flex-1 flex-col justify-end gap-0.5"
                         title="{{ $day['label'] }} · {{ $day['visits'] }} kunjungan · {{ rupiah($day['revenue']) }}">
                        <div class="w-full rounded-t bg-primary-600/80 transition group-hover:bg-primary-600" style="height: {{ max(2, round($day['visits'] / $maxDaily * 78)) }}%"></div>
                        <div class="w-full rounded-t bg-emerald-400/60 transition group-hover:bg-emerald-400" style="height: {{ max(2, round($day['revenue'] / $maxRevenue * 60)) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex justify-between text-[8px] font-bold uppercase tracking-wider text-faint">
                <span>{{ $daily->first()['label'] ?? '' }}</span>
                <span>{{ $daily->last()['label'] ?? '' }}</span>
            </div>
        </div>

        <div class="card card-pad xl:col-span-4">
            <h2 class="text-[14px] font-extrabold text-ink">Distribusi poli</h2>
            <p class="text-[10.5px] font-medium text-faint">Kontribusi kunjungan per poli.</p>
            <div class="mt-4 space-y-3">
                @forelse ($byPoly as $poly)
                    <div>
                        <div class="flex items-center justify-between text-[10.5px]">
                            <span class="flex items-center gap-1.5 font-semibold text-ink"><span class="h-2 w-2 rounded-full" style="background: {{ $poly['color'] }}"></span>{{ $poly['name'] }}</span>
                            <span class="font-bold">{{ $poly['count'] }} <span class="text-faint">({{ $poly['percent'] }}%)</span></span>
                        </div>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-[#f0f1f7]">
                            <div class="h-full rounded-full" style="width: {{ $poly['percent'] }}%; background: {{ $poly['color'] }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-[11px] font-medium text-muted">Belum ada data pada periode ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="card card-pad">
            <h2 class="text-[13px] font-extrabold text-ink">Kunjungan per dokter</h2>
            <div class="mt-3 space-y-2.5">
                @forelse ($byDoctor->take(6) as $doctor)
                    <div class="flex items-center justify-between text-[10.5px]">
                        <span class="truncate font-semibold text-ink/80">{{ $doctor['name'] }}</span>
                        <span class="badge bg-[#f4f5fa] text-muted">{{ $doctor['count'] }}</span>
                    </div>
                @empty
                    <p class="text-[10.5px] font-medium text-muted">Belum ada data.</p>
                @endforelse
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="text-[13px] font-extrabold text-ink">Metode pembayaran</h2>
            <div class="mt-3 space-y-2.5">
                @foreach ($paymentMethods as $method)
                    <div class="flex items-center justify-between text-[10.5px]">
                        <span class="font-semibold text-ink/80">{{ $method['label'] }}</span>
                        <span class="font-bold">{{ rupiah($method['amount']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card card-pad">
            <h2 class="text-[13px] font-extrabold text-ink">Diagnosis terbanyak</h2>
            <div class="mt-3 space-y-2.5">
                @forelse ($diagnoses as $diagnosis)
                    <div class="flex items-center justify-between text-[10.5px]">
                        <span class="truncate font-semibold text-ink/80">{{ $diagnosis['name'] }}</span>
                        <span class="badge bg-[#f4f5fa] text-muted">{{ $diagnosis['count'] }}</span>
                    </div>
                @empty
                    <p class="text-[10.5px] font-medium text-muted">Belum ada diagnosis.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 pb-3 pt-5">
            <div class="rounded-xl bg-[#f4f5fa] p-1">
                @foreach ($typeLabels as $value => $label)
                    <a href="{{ route('reports.index', array_merge(request()->query(), ['type' => $value])) }}"
                       class="inline-flex rounded-lg px-3 py-1.5 text-[10.5px] font-bold transition {{ $type === $value ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <span class="chip">{{ $typeLabels[$type] }} · {{ $summary['visits'] }} kunjungan</span>
        </div>

        @if ($type === 'finance')
            <div class="space-y-6 p-5">
                <div>
                    <h2 class="text-[13px] font-extrabold text-ink">Pendapatan per kasir</h2>
                    <p class="text-[10.5px] font-medium text-faint">Pembayaran pada periode ini menurut kasir pencatat.</p>
                    <div class="table-wrap mt-3">
                        <table class="table">
                            <thead><tr><th>Kasir</th><th class="text-center">Pembayaran</th><th class="text-right">Total</th></tr></thead>
                            <tbody>
                                @forelse ($finance['by_cashier'] as $row)
                                    <tr>
                                        <td class="text-[11px] font-bold">{{ $row['name'] }}</td>
                                        <td class="text-center text-[11px]">{{ $row['count'] }}</td>
                                        <td class="text-right text-[11px] font-extrabold">{{ rupiah($row['amount']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="py-6 text-center text-[11px] font-medium text-muted">Belum ada pembayaran pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr class="bg-[#fafbfe]"><td class="px-4 py-3 text-[10px] font-bold uppercase text-faint">Total</td><td class="text-center text-[11px] font-bold">{{ $finance['by_cashier']->sum('count') }}</td><td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($finance['by_cashier']->sum('amount')) }}</td></tr></tfoot>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-[13px] font-extrabold text-ink">Pendapatan per shift</h2>
                    <p class="text-[10.5px] font-medium text-faint">Pagi 00.00–12.00 · Siang 12.00–24.00 (berdasarkan waktu bayar).</p>
                    <div class="table-wrap mt-3">
                        <table class="table">
                            <thead><tr><th>Tanggal</th><th>Shift</th><th class="text-center">Pembayaran</th><th class="text-right">Total</th></tr></thead>
                            <tbody>
                                @forelse ($finance['by_shift'] as $row)
                                    <tr>
                                        <td class="text-[11px] font-semibold">{{ \Carbon\Carbon::parse($row['date'])->locale('id')->translatedFormat('j F Y') }}</td>
                                        <td class="text-[11px]">{{ $row['label'] }}</td>
                                        <td class="text-center text-[11px]">{{ $row['count'] }}</td>
                                        <td class="text-right text-[11px] font-extrabold">{{ rupiah($row['amount']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="py-6 text-center text-[11px] font-medium text-muted">Belum ada pembayaran pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr class="bg-[#fafbfe]"><td colspan="2" class="px-4 py-3 text-[10px] font-bold uppercase text-faint">Total</td><td class="text-center text-[11px] font-bold">{{ $finance['by_shift']->sum('count') }}</td><td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($finance['by_shift']->sum('amount')) }}</td></tr></tfoot>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-[13px] font-extrabold text-ink">Rekap diskon</h2>
                    <p class="text-[10.5px] font-medium text-faint">Tagihan pada periode ini yang memiliki diskon &gt; 0.</p>
                    <div class="table-wrap mt-3">
                        <table class="table">
                            <thead><tr><th>No. Tagihan</th><th>Pasien</th><th>Tanggal</th><th class="text-right">Diskon</th><th class="text-right">Grand Total</th></tr></thead>
                            <tbody>
                                @forelse ($finance['discounts'] as $row)
                                    <tr>
                                        <td class="text-[10.5px] font-bold">{{ $row['no_invoice'] }}</td>
                                        <td class="text-[11px]">{{ $row['patient'] }}</td>
                                        <td class="text-[11px]">{{ $row['date'] }}</td>
                                        <td class="text-right text-[11px] font-extrabold">{{ rupiah($row['discount']) }}</td>
                                        <td class="text-right text-[11px]">{{ rupiah($row['grand_total']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-6 text-center text-[11px] font-medium text-muted">Tidak ada diskon pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr class="bg-[#fafbfe]"><td colspan="3" class="px-4 py-3 text-[10px] font-bold uppercase text-faint">Total diskon</td><td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($finance['total_discount']) }}</td><td></td></tr></tfoot>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-[13px] font-extrabold text-ink">Piutang menua (aging)</h2>
                    <p class="text-[10.5px] font-medium text-faint">Seluruh tagihan berjalan (sisa &gt; 0) menurut umur tagihan terhadap hari ini.</p>
                    <div class="table-wrap mt-3">
                        <table class="table">
                            <thead><tr><th>Umur Tagihan</th><th class="text-center">Jumlah Tagihan</th><th class="text-right">Total Sisa</th></tr></thead>
                            <tbody>
                                @foreach ($finance['aging'] as $row)
                                    <tr>
                                        <td class="text-[11px] font-bold">{{ $row['bucket'] }}</td>
                                        <td class="text-center text-[11px]">{{ $row['count'] }}</td>
                                        <td class="text-right text-[11px] font-extrabold">{{ rupiah($row['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr class="bg-[#fafbfe]"><td class="px-4 py-3 text-[10px] font-bold uppercase text-faint">Total piutang berjalan</td><td class="text-center text-[11px] font-bold">{{ $finance['aging']->sum('count') }}</td><td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($finance['total_outstanding']) }}</td></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        @elseif ($type === 'revenue')
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th class="text-center">Kunjungan</th><th class="text-right">Pendapatan</th></tr></thead>
                    <tbody>
                        @foreach ($daily as $day)
                            <tr>
                                <td class="text-[11px] font-semibold">{{ $day['label'] }}</td>
                                <td class="text-center text-[11px]">{{ $day['visits'] }}</td>
                                <td class="text-right text-[11px] font-extrabold">{{ rupiah($day['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr class="bg-[#fafbfe]"><td class="px-4 py-3 text-[10px] font-bold uppercase text-faint">Total</td><td class="text-center text-[11px] font-bold">{{ $daily->sum('visits') }}</td><td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($daily->sum('revenue')) }}</td></tr></tfoot>
                </table>
            </div>
        @elseif ($type === 'services')
            @if ($services->isEmpty())
                <x-empty-state title="Belum ada tindakan" description="Tidak ada tindakan tercatat pada periode ini." icon="stethoscope" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Layanan / tindakan</th><th>Kategori</th><th class="text-center">Qty</th><th class="text-right">Pendapatan</th></tr></thead>
                        <tbody>
                            @foreach ($services as $service)
                                <tr>
                                    <td class="text-[11px] font-bold">{{ $service['name'] }}</td>
                                    <td class="text-[10.5px] capitalize">{{ $service['category'] }}</td>
                                    <td class="text-center text-[11px]">{{ $service['qty'] }}</td>
                                    <td class="text-right text-[11px] font-extrabold">{{ rupiah($service['revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($visits->isEmpty())
                <x-empty-state title="Belum ada kunjungan" description="Tidak ada kunjungan pada periode dan filter ini." icon="calendar" />
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>No. Kunjungan</th><th>Tanggal</th><th>Pasien</th><th>Poli / Dokter</th><th>Status</th><th class="text-right">Tagihan</th></tr></thead>
                        <tbody>
                            @foreach ($visits->take(25) as $visit)
                                <tr>
                                    <td class="text-[10.5px] font-bold">{{ $visit->no_kunjungan }}</td>
                                    <td class="text-[10.5px]">{{ $visit->visit_date?->format('d/m/Y') }}</td>
                                    <td>
                                        <p class="text-[11px] font-semibold">{{ $visit->patient?->name }}</p>
                                        <p class="text-[9.5px] font-medium text-faint">{{ $visit->patient?->no_rm }}</p>
                                    </td>
                                    <td>
                                        <p class="text-[10.5px]">{{ $visit->polyclinic?->name }}</p>
                                        <p class="text-[9.5px] font-medium text-faint">{{ $visit->doctor?->user?->name }}</p>
                                    </td>
                                    <td><x-badge :status="$visit->status" /></td>
                                    <td class="text-right text-[11px] font-semibold">{{ $visit->invoice ? rupiah($visit->invoice->grand_total) : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($visits->count() > 25)
                    <p class="border-t border-line px-4 py-2.5 text-[10px] font-medium text-faint">Menampilkan 25 dari {{ $visits->count() }} kunjungan. Unduh Excel untuk data lengkap.</p>
                @endif
            @endif
        @endif
    </div>
</x-app-layout>