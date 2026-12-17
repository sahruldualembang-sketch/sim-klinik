<x-app-layout>
    <x-slot name="title">Antrean</x-slot>

    <x-page-header title="Antrean Pasien" :subtitle="'Pantau dan kelola alur antrean · '.now()->locale('id')->translatedFormat('l, j F Y')">
        <x-slot name="actions">
            <a href="{{ route('queues.display') }}" target="_blank" class="btn-secondary"><x-icon name="monitor" class="h-4 w-4" /> Layar Antrean</a>
            @can('queues.manage')
                @if ($polyclinicId)
                    <form method="POST" action="{{ route('queues.call-next') }}">
                        @csrf
                        <input type="hidden" name="polyclinic_id" value="{{ $polyclinicId }}">
                        <button type="submit"
                                @disabled(! $nextWaiting)
                                @class(['btn-primary', 'opacity-50 cursor-not-allowed' => ! $nextWaiting])
                                title="{{ $nextWaiting ? 'Panggil '.$nextWaiting->queue_code : 'Tidak ada antrean menunggu di poli ini' }}">
                            <x-icon name="bell" class="h-4 w-4" /> Panggil Berikutnya
                        </button>
                    </form>
                @endif
            @endcan
            @can('registrations.create')
                <a href="{{ route('registrations.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Daftarkan Pasien</a>
            @endcan
        </x-slot>
    </x-page-header>

    @can('queues.manage')
        @if (! $polyclinicId)
            <div class="card mb-4 p-4">
                <div class="mb-3 flex items-center gap-2">
                    <x-icon name="bell" class="h-4 w-4 text-primary-600" />
                    <p class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-ink">Panggil berikutnya per poli</p>
                    <span class="text-[10px] font-semibold text-muted">— pilih poli yang sedang dilayani</span>
                </div>
                @if ($nextByPoly->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($nextByPoly as $groupId => $item)
                            <form method="POST" action="{{ route('queues.call-next') }}">
                                @csrf
                                <input type="hidden" name="polyclinic_id" value="{{ $groupId }}">
                                <button type="submit"
                                        class="btn-secondary btn-sm"
                                        title="Panggil {{ $item['visit']->queue_code }} di {{ $item['visit']->polyclinic?->name }}">
                                    <x-icon name="bell" class="h-3.5 w-3.5" />
                                    {{ $item['visit']->queue_code }} · {{ $item['visit']->polyclinic?->name }}
                                    <span class="ml-1 rounded-full bg-primary-100 px-1.5 py-0.5 text-[9px] font-bold text-primary-700">{{ $item['count'] }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                @else
                    <p class="text-[11px] font-semibold text-muted">Tidak ada antrean berstatus menunggu saat ini.</p>
                @endif
            </div>
        @endif
    @endcan

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-5">
        <x-stat-card label="Total hari ini" :value="$stats['total']" icon="queue" hint="seluruh antrean" />
        <x-stat-card label="Menunggu" :value="$stats['menunggu']" icon="clock" hint="belum dipanggil" />
        <x-stat-card label="Dipanggil" :value="$stats['dipanggil']" icon="bell" hint="menuju ruang periksa" />
        <x-stat-card label="Dilayani" :value="$stats['dilayani']" icon="stethoscope" hint="perawat / dokter" />
        <x-stat-card label="Selesai" :value="$stats['selesai']" icon="check" hint="kunjungan ditutup" />
    </div>

    @if ($latestCall)
        <div class="mb-4 flex flex-wrap items-center gap-4 rounded-2xl border border-primary-200 bg-primary-600 px-5 py-4 text-white shadow-primary">
            <span class="grid h-12 w-12 place-items-center rounded-xl bg-white/15"><x-icon name="bell" class="h-5 w-5" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-[9.5px] font-bold uppercase tracking-[0.16em] text-white/60">Panggilan terakhir</p>
                <p class="text-[20px] font-extrabold leading-tight">{{ $latestCall->queue_code }} · {{ $latestCall->patient?->name }}</p>
                <p class="text-[10.5px] font-semibold text-white/60">{{ $latestCall->polyclinic?->name }} · {{ $latestCall->doctor?->user?->name }} · {{ $latestCall->called_at?->format('H:i') }}</p>
            </div>
            @if ($latestCall->status === 'menunggu' || $latestCall->status === 'dipanggil')
                @can('queues.manage')
                    <form method="POST" action="{{ route('queues.call', $latestCall) }}">
                        @csrf
                        <button class="rounded-xl bg-white px-4 py-2 text-[11px] font-extrabold text-primary-700 transition hover:bg-primary-50">Panggil Ulang</button>
                    </form>
                @endcan
            @endif
        </div>
    @endif

    <div class="card mb-4 p-4">
        <div class="flex flex-wrap items-end gap-2.5">
            <form method="GET" action="{{ route('queues.index') }}" class="flex flex-wrap items-end gap-2.5">
                <div>
                    <label for="polyclinic_id" class="label">Poli</label>
                    <select id="polyclinic_id" name="polyclinic_id" class="input w-[170px]">
                        <option value="">Semua poli</option>
                        @foreach ($polyclinics as $poly)
                            <option value="{{ $poly->id }}" @selected((string) $polyclinicId === (string) $poly->id)>{{ $poly->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="label">Tampilkan</label>
                    <select id="status" name="status" class="input w-[170px]">
                        <option value="aktif" @selected($status === 'aktif')>Antrean aktif</option>
                        <option value="semua" @selected($status === 'semua')>Semua status</option>
                        <option value="selesai" @selected($status === 'selesai')>Selesai</option>
                        <option value="batal" @selected($status === 'batal')>Batal</option>
                    </select>
                </div>
                <button class="btn-primary" type="submit">Terapkan</button>
                <a href="{{ route('queues.index') }}" class="btn-ghost">Reset</a>
            </form>
            <span class="ml-auto chip">Diperbarui {{ now()->format('H:i:s') }}</span>
        </div>
    </div>

    <div class="card overflow-hidden">
        @if ($visits->isEmpty())
            <x-empty-state title="Tidak ada antrean" description="Belum ada pasien pada filter yang dipilih." icon="queue" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Antrean</th>
                            <th>Pasien</th>
                            <th>Poli / Dokter</th>
                            <th>Vital</th>
                            <th>Check-in</th>
                            <th>Status</th>
                            <th class="text-right">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($visits as $visit)
                            <tr>
                                <td>
                                    <span class="badge bg-primary-50 text-primary-700">{{ $visit->queue_code }}</span>
                                    <p class="mt-1 text-[9px] font-medium text-faint">{{ $visit->no_kunjungan }}</p>
                                </td>
                                <td>
                                    @can('patients.view')
                                        <a href="{{ route('patients.show', $visit->patient) }}" class="text-[11.5px] font-bold text-ink hover:text-primary-600">{{ $visit->patient?->name }}</a>
                                    @else
                                        <span class="text-[11.5px] font-bold text-ink">{{ $visit->patient?->name }}</span>
                                    @endcan
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }} · {{ $visit->patient?->age }} thn</p>
                                </td>
                                <td>
                                    <p class="text-[11.5px] font-semibold">{{ $visit->polyclinic?->name }}</p>
                                    <p class="text-[10px] font-medium text-faint">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                </td>
                                <td>
                                    @if ($visit->latestVitalSign)
                                        <span class="badge bg-emerald-50 text-emerald-700"><x-icon name="check" class="h-2.5 w-2.5" /> Tercatat</span>
                                    @else
                                        <span class="text-[10px] font-medium text-faint">Belum</span>
                                    @endif
                                </td>
                                <td class="text-[11px]">{{ $visit->check_in_at?->format('H:i') ?? '—' }}</td>
                                <td><x-badge :status="$visit->status" /></td>
                                <td>
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if ($visit->status === 'menunggu')
                                            @can('queues.manage')
                                                <form method="POST" action="{{ route('queues.call', $visit) }}">@csrf<button class="btn-soft btn-sm">Panggil</button></form>
                                            @endcan
                                        @elseif ($visit->status === 'dipanggil')
                                            @can('vitals.create')
                                                <a href="{{ route('vitals.create', $visit) }}" class="btn-soft btn-sm">Input Vital</a>
                                            @endcan
                                        @elseif ($visit->status === 'diperiksa_perawat')
                                            @can('medical-records.view')
                                                <a href="{{ route('medical-records.show', $visit) }}" class="btn-secondary btn-sm">Lihat RME</a>
                                            @endcan
                                        @elseif ($visit->status === 'diperiksa_dokter')
                                            @can('medical-records.view')
                                                <a href="{{ route('medical-records.show', $visit) }}" class="btn-soft btn-sm">Buka RME</a>
                                            @endcan
                                        @elseif ($visit->status === 'menunggu_pembayaran')
                                            @if ($visit->invoice)
                                                @can('invoices.view')
                                                    <a href="{{ route('cashier.show', $visit->invoice) }}" class="btn-soft btn-sm">Kasir</a>
                                                @endcan
                                            @else
                                                @can('invoices.create')
                                                    <form method="POST" action="{{ route('cashier.generate', $visit) }}">@csrf<button class="btn-soft btn-sm">Buat Tagihan</button></form>
                                                @endcan
                                            @endif
                                        @endif

                                        @if (in_array($visit->status, ['menunggu', 'dipanggil', 'diperiksa_perawat', 'diperiksa_dokter'], true) && auth()->user()->can('queues.manage'))
                                            <form method="POST" action="{{ route('queues.status', $visit) }}" onsubmit="return confirm('Batalkan kunjungan ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="batal">
                                                <button class="btn-ghost btn-sm text-red-500 hover:bg-red-50 hover:text-red-600">Batal</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $visits->links() }}</div>
        @endif
    </div>
    @push('scripts')
    @include('partials.announce-script')
    <script>
        // Bunyi singkat saat operator menekan tombol Panggil (user gesture,
        // jadi AudioContext diizinkan browser). Tidak mengubah logika antrean.
        document.querySelectorAll('form[action*="/berikutnya"], form[action*="/panggil"]').forEach(function (form) {
            form.addEventListener('submit', function () {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    const ctx = new Ctx();
                    if (ctx.state === 'suspended') ctx.resume();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    const t = ctx.currentTime;
                    osc.frequency.setValueAtTime(880, t);
                    gain.gain.setValueAtTime(0.0001, t);
                    gain.gain.exponentialRampToValueAtTime(0.08, t + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.25);
                    osc.start(t);
                    osc.stop(t + 0.25);
                } catch (e) { /* audio tidak tersedia; abaikan */ }
            });
        });
    </script>
    @endpush
</x-app-layout>