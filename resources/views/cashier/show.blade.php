<x-app-layout>
    <x-slot name="title">Invoice {{ $invoice->no_invoice }}</x-slot>

    <x-page-header :title="'Invoice '.$invoice->no_invoice" :subtitle="$invoice->patient?->name.' · '.$invoice->visit?->polyclinic?->name.' · '.$invoice->visit?->visit_date?->locale('id')->translatedFormat('j F Y')">
        <x-slot name="actions">
            <a href="{{ route('cashier.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kasir</a>
            <a href="{{ route('cashier.receipt', $invoice) }}" class="btn-primary"><x-icon name="printer" class="h-4 w-4" /> Cetak Kuitansi</a>
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line bg-[#fafbfe] px-6 py-5">
                    <div>
                        <p class="text-[14px] font-extrabold text-ink">{{ setting('name', 'Klinik Sehat Nusantara') }}</p>
                        <p class="text-[9.5px] font-medium text-faint">{{ setting('address', '') }}</p>
                        <p class="text-[9.5px] font-medium text-faint">{{ setting('phone', '') }} · {{ setting('email', '') }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[15px] font-extrabold uppercase tracking-wider text-primary-700">Invoice</p>
                        <p class="text-[10.5px] font-bold">{{ $invoice->no_invoice }}</p>
                        <p class="text-[9.5px] font-medium text-faint">{{ $invoice->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 px-6 py-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[9px] font-bold uppercase tracking-widest text-faint">Ditagihkan kepada</p>
                        <p class="mt-1 text-[12.5px] font-extrabold text-ink">{{ $invoice->patient?->name }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $invoice->patient?->no_rm }} · {{ $invoice->patient?->phone ?: '—' }}</p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[9px] font-bold uppercase tracking-widest text-faint">Kunjungan</p>
                        <p class="mt-1 text-[11px] font-bold text-ink">{{ $invoice->visit?->no_kunjungan }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $invoice->visit?->doctor?->user?->name ?? '—' }}</p>
                        <div class="mt-1"><x-badge :status="$invoice->status" /></div>
                    </div>
                </div>

                <div class="px-6 pb-5">
                    <div class="overflow-hidden rounded-xl border border-line">
                        <table class="w-full text-left">
                            <thead class="bg-[#fafbfe]">
                                <tr>
                                    <th class="px-4 py-2.5 text-[9px] font-bold uppercase tracking-wider text-faint">Deskripsi</th>
                                    <th class="px-4 py-2.5 text-center text-[9px] font-bold uppercase tracking-wider text-faint">Qty</th>
                                    <th class="px-4 py-2.5 text-right text-[9px] font-bold uppercase tracking-wider text-faint">Harga</th>
                                    <th class="px-4 py-2.5 text-right text-[9px] font-bold uppercase tracking-wider text-faint">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($invoice->items as $item)
                                    <tr class="border-t border-line">
                                        <td class="px-4 py-3">
                                            <p class="text-[11px] font-bold text-ink">{{ $item->description }}</p>
                                            <p class="text-[9px] font-medium capitalize text-faint">{{ ['consultation' => 'Konsultasi', 'procedure' => 'Tindakan', 'medicine' => 'Obat', 'supporting' => 'Penunjang'][$item->item_type] ?? $item->item_type }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-center text-[10.5px]">{{ $item->qty }}</td>
                                        <td class="px-4 py-3 text-right text-[10.5px]">{{ rupiah($item->unit_price) }}</td>
                                        <td class="px-4 py-3 text-right text-[11px] font-extrabold">{{ rupiah($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 ml-auto w-full max-w-[280px] space-y-2 text-[11px]">
                        <div class="flex justify-between"><span class="font-semibold text-faint">Subtotal</span><span class="font-bold">{{ rupiah($invoice->subtotal) }}</span></div>
                        <div class="flex justify-between"><span class="font-semibold text-faint">Diskon</span><span class="font-bold text-red-500">- {{ rupiah($invoice->discount) }}</span></div>
                        <div class="flex justify-between border-t border-line pt-2"><span class="text-[12px] font-extrabold text-ink">Grand total</span><span class="text-[13px] font-extrabold text-primary-700">{{ rupiah($invoice->grand_total) }}</span></div>
                        <div class="flex justify-between"><span class="font-semibold text-faint">Sudah dibayar</span><span class="font-bold text-emerald-600">{{ rupiah($invoice->paid_amount) }}</span></div>
                        <div class="flex justify-between rounded-lg bg-[#fafbfe] px-3 py-2"><span class="font-bold text-ink">Sisa</span><span class="font-extrabold text-ink">{{ rupiah($invoice->remaining) }}</span></div>
                    </div>
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Riwayat pembayaran</h2>
                @if ($invoice->payments->isEmpty())
                    <p class="mt-2 text-[11px] font-medium text-muted">Belum ada pembayaran tercatat.</p>
                @else
                    <div class="mt-3 space-y-2">
                        @foreach ($invoice->payments as $payment)
                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-line p-3">
                                <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600"><x-icon name="check" class="h-4 w-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[11px] font-bold text-ink">{{ \App\Models\Payment::$methods[$payment->method] ?? ucfirst($payment->method) }}</p>
                                    <p class="text-[9.5px] font-medium text-faint">{{ $payment->no_payment }} · {{ $payment->paid_at?->locale('id')->translatedFormat('j M Y, H:i') }} · {{ $payment->cashier?->name }}</p>
                                </div>
                                <span class="text-[12px] font-extrabold text-emerald-600">{{ rupiah($payment->amount) }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-4">
            @if ($invoice->status === 'lunas')
                <div class="card card-pad border-emerald-200 bg-emerald-50 text-center">
                    <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="h-6 w-6" /></span>
                    <p class="mt-3 text-[14px] font-extrabold text-emerald-800">Tagihan lunas</p>
                    <p class="mt-1 text-[10.5px] font-medium text-emerald-700">Dibayar pada {{ $invoice->paid_at?->locale('id')->translatedFormat('j F Y, H:i') }}</p>
                    <a href="{{ route('cashier.receipt', $invoice) }}" class="btn-primary mt-4 w-full"><x-icon name="printer" class="h-4 w-4" /> Cetak Kuitansi</a>
                </div>
            @else
                @can('invoices.pay')
                    <div class="card card-pad">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[13px] font-extrabold text-ink">Proses pembayaran</h2>
                            <span class="badge bg-primary-50 text-primary-700">{{ rupiah($invoice->remaining) }}</span>
                        </div>

                        @if ($errors->any())
                            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[10.5px] font-semibold text-red-600">{{ $errors->first() }}</div>
                        @endif

                        <form method="POST" action="{{ route('cashier.pay', $invoice) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label class="label">Metode pembayaran</label>
                                <select name="method" class="input" required>
                                    @foreach (\App\Models\Payment::$methods as $value => $label)
                                        {{-- Metode "Asuransi" disembunyikan: belum ada arahan soal BPJS.
                                             Nilai tetap ada di model agar pembayaran lama tetap terbaca. --}}
                                        @continue($value === 'asuransi')
                                        <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label">Nominal</label>
                                <input type="number" name="amount" value="{{ old('amount', $invoice->remaining) }}" min="1" max="{{ $invoice->remaining }}" step="1" class="input" required>
                                <p class="hint">Sisa tagihan {{ rupiah($invoice->remaining) }}</p>
                            </div>
                            <div>
                                <label class="label">No. referensi <span class="font-medium text-faint">(opsional)</span></label>
                                <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="input" placeholder="No. transaksi / approval">
                            </div>
                            <div>
                                <label class="label">Catatan</label>
                                <input type="text" name="notes" value="{{ old('notes') }}" class="input" placeholder="Opsional">
                            </div>
                            <button class="btn-primary w-full"><x-icon name="check" class="h-4 w-4" /> Simpan Pembayaran</button>
                        </form>
                    </div>
                @endcan
            @endif

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Ringkasan</h3>
                <dl class="mt-3 space-y-2 text-[10.5px]">
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Total tagihan</dt><dd class="font-bold">{{ rupiah($invoice->grand_total) }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Dibayar</dt><dd class="font-bold text-emerald-600">{{ rupiah($invoice->paid_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Sisa</dt><dd class="font-extrabold">{{ rupiah($invoice->remaining) }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Dibuat oleh</dt><dd class="font-bold">{{ $invoice->creator?->name ?? '—' }}</dd></div>
                </dl>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="shield" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Transaksi teraudit</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Setiap pembayaran mencatat kasir, metode, nominal, dan waktu. Kuitansi dapat diunduh ulang kapan saja.</p>
            </div>
        </aside>
    </div>
</x-app-layout>