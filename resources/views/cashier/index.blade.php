<x-app-layout>
    <x-slot name="title">Kasir</x-slot>

    <x-page-header title="Kasir & Pembayaran" :subtitle="'Rekap transaksi · '.$date->locale('id')->translatedFormat('l, j F Y')">
        <x-slot name="actions">
            @can('reports.view')
                <a href="{{ route('reports.index', ['from' => $date->toDateString(), 'to' => $date->toDateString()]) }}" class="btn-secondary"><x-icon name="chart" class="h-4 w-4" /> Laporan</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Pendapatan" :value="rupiah($stats['revenue'])" icon="wallet" hint="pembayaran diterima" variant="primary" />
        <x-stat-card label="Tagihan" :value="$stats['invoices']" icon="receipt" hint="total tagihan hari ini" />
        <x-stat-card label="Belum dibayar" :value="$stats['unpaid']" icon="clock" :hint="rupiah($stats['unpaid_amount']).' tertunda'" />
        <x-stat-card label="Lunas" :value="$stats['paid_count']" icon="check" :hint="'rata-rata '.rupiah($stats['average'])" />
    </div>

    @if ($readyToBill->isNotEmpty())
        <div class="mb-4 rounded-2xl border border-primary-200 bg-primary-50 p-4">
            <div class="flex items-center gap-2">
                <x-icon name="info" class="h-4 w-4 text-primary-600" />
                <p class="text-[11.5px] font-extrabold text-primary-800">{{ $readyToBill->count() }} kunjungan siap ditagihkan</p>
            </div>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($readyToBill as $visit)
                    <div class="flex items-center gap-2.5 rounded-xl border border-primary-100 bg-white p-2.5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-100 text-[9px] font-extrabold text-primary-700">{{ initials($visit->patient?->name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[11px] font-bold text-ink">{{ $visit->patient?->name }}</p>
                            <p class="text-[9px] font-semibold text-faint">{{ $visit->queue_code }} · {{ $visit->polyclinic?->name }} · {{ $visit->procedures->count() }} tindakan</p>
                        </div>
                        @can('invoices.create')
                            <form method="POST" action="{{ route('cashier.generate', $visit) }}">@csrf<button class="btn-soft btn-sm">Buat Tagihan</button></form>
                        @endcan
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('cashier.index') }}" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label for="date" class="label">Tanggal</label>
                <input id="date" type="date" name="date" value="{{ $date->toDateString() }}" class="input w-[170px]">
            </div>
            <div class="min-w-[210px] flex-1">
                <label for="q" class="label">Cari invoice / pasien</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ $q }}" type="search" class="input pl-10" placeholder="No. invoice, nama pasien, No. RM…">
                </div>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input w-[150px]">
                    <option value="">Semua</option>
                    <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum bayar</option>
                    <option value="sebagian" @selected(request('status') === 'sebagian')>Sebagian</option>
                    <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                </select>
            </div>
            <button class="btn-primary">Terapkan</button>
            <a href="{{ route('cashier.index') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($invoices->isEmpty())
            <x-empty-state title="Belum ada tagihan" description="Tagihan dibuat dari kunjungan yang sudah selesai diperiksa dokter." icon="receipt" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Invoice</th><th>Pasien</th><th>Kunjungan</th><th class="text-right">Grand total</th><th class="text-right">Dibayar</th><th>Status</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td>
                                    <p class="text-[11px] font-extrabold">{{ $invoice->no_invoice }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $invoice->created_at?->format('H:i') }}</p>
                                </td>
                                <td>
                                    <p class="text-[11.5px] font-bold">{{ $invoice->patient?->name }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $invoice->patient?->no_rm }}</p>
                                </td>
                                <td>
                                    <p class="text-[10.5px] font-semibold">{{ $invoice->visit?->polyclinic?->name }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $invoice->items->count() }} item · {{ $invoice->visit?->visit_date?->format('d/m/Y') }}</p>
                                </td>
                                <td class="text-right text-[11.5px] font-extrabold">{{ rupiah($invoice->grand_total) }}</td>
                                <td class="text-right text-[11px]">{{ rupiah($invoice->paid_amount) }}</td>
                                <td><x-badge :status="$invoice->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('cashier.show', $invoice) }}" class="btn-soft btn-sm">Buka</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $invoices->links() }}</div>
        @endif
    </div>
</x-app-layout>