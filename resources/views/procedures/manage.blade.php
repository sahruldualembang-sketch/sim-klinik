<x-app-layout>
    <x-slot name="title">Tindakan · {{ $visit->patient?->name }}</x-slot>

    @php
        $locked = $visit->invoice?->status === 'lunas' || in_array($visit->status, [\App\Models\Visit::STATUS_BATAL, \App\Models\Visit::STATUS_SELESAI], true);
    @endphp

    <x-page-header :title="'Tindakan · '.$visit->patient?->name" :subtitle="'Antrean '.$visit->queue_code.' · '.$visit->polyclinic?->name.' · '.$visit->doctor?->user?->name">
        <x-slot name="actions">
            <a href="{{ route('procedures.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Daftar</a>
            @can('medical-records.view')
                <a href="{{ route('medical-records.show', $visit) }}" class="btn-soft">Rekam Medis</a>
            @endcan
        </x-slot>
    </x-page-header>

    @if ($locked)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
            <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
            <p class="text-[11px] font-semibold text-amber-700">Tagihan kunjungan sudah lunas. Tindakan tidak dapat ditambah atau diubah untuk menjaga integritas transaksi.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-primary-600 text-[12px] font-extrabold text-white">{{ initials($visit->patient?->name) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-extrabold text-ink">{{ $visit->patient?->name }}</p>
                        <p class="text-[10.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }} · {{ $visit->patient?->age }} tahun · {{ $visit->patient?->gender_label }}</p>
                    </div>
                    <x-badge :status="$visit->status" />
                </div>
            </div>

            @can('procedures.create')
                @unless ($locked)
                    <div class="card card-pad" x-data="{ service: '', qty: 1, get price() { const el = this.$refs.service; return el && el.selectedOptions.length ? parseFloat(el.selectedOptions[0].dataset.price || 0) : 0; }, get subtotal() { return this.price * this.qty; } }">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Tambah tindakan</h2>
                        <p class="text-[10.5px] font-medium text-faint">Pilih dari master layanan. Tarif mengikuti pengaturan klinik.</p>

                        <form method="POST" action="{{ route('procedures.store', $visit) }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-12">
                            @csrf
                            <div class="sm:col-span-6">
                                <label class="label">Layanan / tindakan</label>
                                <select name="service_id" x-ref="service" x-model="service" class="input" required>
                                    <option value="" data-price="0">Pilih tindakan</option>
                                    @foreach ($services as $service)
                                        <option value="{{ $service->id }}" data-price="{{ $service->price }}">{{ $service->name }} — {{ rupiah($service->price) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Qty</label>
                                <input type="number" name="qty" x-model.number="qty" min="1" max="50" class="input" required>
                            </div>
                            <div class="sm:col-span-4">
                                <label class="label">Subtotal</label>
                                <div class="flex h-[42px] items-center justify-between rounded-xl border border-line bg-[#fafbfe] px-3.5">
                                    <span class="text-[12.5px] font-extrabold text-ink" x-text="'Rp ' + subtotal.toLocaleString('id-ID')"></span>
                                    <span class="text-[9px] font-bold text-faint">otomatis</span>
                                </div>
                            </div>
                            <div class="sm:col-span-12">
                                <label class="label">Catatan tindakan</label>
                                <input type="text" name="notes" class="input" placeholder="Opsional, misalnya lokasi atau kondisi khusus">
                            </div>
                            <div class="sm:col-span-12 flex justify-end">
                                <button class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambahkan Tindakan</button>
                            </div>
                        </form>
                    </div>
                @endunless
            @endcan

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 pb-3 pt-5">
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">Tindakan tercatat</h2>
                        <p class="text-[10.5px] font-medium text-faint">Tersinkron otomatis dengan tagihan.</p>
                    </div>
                    <span class="badge bg-[#f4f5fa] text-muted">{{ $visit->procedures->count() }} item</span>
                </div>

                @if ($visit->procedures->isEmpty())
                    <x-empty-state title="Belum ada tindakan" description="Tambahkan tindakan dari master tarif di atas." icon="stethoscope" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Tindakan</th><th>Pelaksana</th><th class="text-center">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($visit->procedures as $procedure)
                                    <tr>
                                        <td>
                                            <p class="text-[11.5px] font-bold">{{ $procedure->service?->name }}</p>
                                            <p class="text-[9.5px] font-medium text-faint">{{ $procedure->notes ?: 'Tanpa catatan' }}</p>
                                        </td>
                                        <td class="text-[10.5px]">{{ $procedure->performer?->name ?? '—' }}</td>
                                        <td class="text-center text-[11px]">{{ $procedure->qty }}</td>
                                        <td class="text-right text-[11px]">{{ rupiah($procedure->unit_price) }}</td>
                                        <td class="text-right text-[11px] font-extrabold">{{ rupiah($procedure->subtotal) }}</td>
                                        <td class="text-right">
                                            @can('procedures.delete')
                                                @unless ($locked)
                                                    <form method="POST" action="{{ route('procedures.destroy', $procedure) }}" onsubmit="return confirm('Hapus tindakan ini?')">
                                                        @csrf @method('DELETE')
                                                        <button class="btn-ghost btn-sm text-red-500"><x-icon name="trash" class="h-3.5 w-3.5" /></button>
                                                    </form>
                                                @endunless
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-[#fafbfe]">
                                    <td colspan="4" class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-wider text-faint">Total tindakan</td>
                                    <td class="px-4 py-3 text-right text-[12px] font-extrabold text-primary-700">{{ rupiah($visit->procedures->sum('subtotal')) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Tanda vital</h3>
                @if ($visit->latestVitalSign)
                    @php $vital = $visit->latestVitalSign; @endphp
                    <dl class="mt-3 space-y-2 text-[10.5px]">
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Tekanan darah</dt><dd class="font-bold">{{ $vital->blood_pressure }} mmHg</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Suhu</dt><dd class="font-bold">{{ $vital->temperature }} °C</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Nadi</dt><dd class="font-bold">{{ $vital->pulse }} bpm</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Respirasi</dt><dd class="font-bold">{{ $vital->respiration }} x/mnt</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">BMI</dt><dd class="font-bold">{{ $vital->bmi }}</dd></div>
                    </dl>
                    <p class="mt-2 text-[9px] font-medium text-faint">Dicatat {{ $vital->recorded_at?->locale('id')->translatedFormat('j M Y, H:i') }} oleh {{ $vital->nurse?->name }}</p>
                @else
                    <p class="mt-2 text-[10.5px] font-medium text-muted">Belum dicatat.</p>
                @endif
            </div>

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Ringkasan tagihan</h3>
                @if ($visit->invoice)
                    <dl class="mt-3 space-y-2 text-[10.5px]">
                        <div class="flex justify-between"><dt class="font-semibold text-faint">No. invoice</dt><dd class="font-bold">{{ $visit->invoice->no_invoice }}</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Subtotal</dt><dd class="font-bold">{{ rupiah($visit->invoice->subtotal) }}</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Diskon</dt><dd class="font-bold">{{ rupiah($visit->invoice->discount) }}</dd></div>
                        <div class="flex justify-between border-t border-line pt-2"><dt class="font-bold text-ink">Grand total</dt><dd class="font-extrabold text-primary-700">{{ rupiah($visit->invoice->grand_total) }}</dd></div>
                        <div class="flex justify-between"><dt class="font-semibold text-faint">Status</dt><dd><x-badge :status="$visit->invoice->status" /></dd></div>
                    </dl>
                    @can('invoices.view')
                        <a href="{{ route('cashier.show', $visit->invoice) }}" class="btn-secondary mt-3 w-full">Buka Kasir</a>
                    @endcan
                @else
                    <p class="mt-2 text-[10.5px] font-medium text-muted">Tagihan belum dibuat. Tindakan akan otomatis masuk saat kasir membuat tagihan.</p>
                @endif
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="info" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Sinkronisasi tarif</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Perubahan tindakan pada kunjungan yang belum lunas akan memperbarui rincian tagihan secara otomatis.</p>
            </div>
        </aside>
    </div>
</x-app-layout>