<x-app-layout>
    <x-slot name="title">Integrasi</x-slot>

    <x-page-header title="Integrasi Eksternal" subtitle="Pondasi koneksi laboratorium, radiologi, dan pembayaran.">
        <x-slot name="actions">
            @can('integrations.view')
                <a href="{{ route('integrations.logs') }}" class="btn-secondary"><x-icon name="file" class="h-4 w-4" /> Log Integrasi</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total integrasi" :value="$stats['total']" icon="plug" hint="modul terdaftar" />
        <x-stat-card label="Aktif" :value="$stats['active']" icon="check" hint="diaktifkan" />
        <x-stat-card label="Terkonfigurasi" :value="$stats['configured']" icon="settings" hint="memiliki endpoint" />
        <x-stat-card label="Log hari ini" :value="$stats['logs_today']" icon="activity" hint="pertukaran data" />
    </div>

    <div class="mb-4 rounded-2xl border border-blue-200 bg-blue-50 px-4 py-3">
        <p class="text-[10.5px] font-semibold leading-relaxed text-blue-800">
            <strong>Mode standalone.</strong> MVP berjalan mandiri tanpa memanggil sistem eksternal. Tombol “Validasi Konfigurasi” hanya memeriksa kelengkapan URL/API key dan mencatat log — bukan bukti koneksi nyata.
        </p>
    </div>

    <div x-data="{ editIntegration: null }" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($configs as $config)
                    @php
                        $icon = match ($config->type) {
                            'apotek' => 'pill', 'lab' => 'flask', 'radiologi' => 'scan',
                            'payment' => 'credit-card', default => 'shield',
                        };
                    @endphp
                    <div class="card p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$icon" class="h-5 w-5" /></span>
                                <div>
                                    <p class="text-[11.5px] font-extrabold text-ink">{{ $config->name }}</p>
                                    <p class="text-[9.5px] font-semibold uppercase tracking-wider text-faint">{{ \App\Models\IntegrationConfig::$types[$config->type] ?? $config->type }}</p>
                                </div>
                            </div>
                            @if ($config->is_active)
                                <x-badge status="aktif" label="Aktif" />
                            @else
                                <x-badge status="nonaktif" label="Nonaktif" />
                            @endif
                        </div>

                        <div class="mt-3 space-y-1.5 text-[10px]">
                            <div class="flex justify-between gap-2"><span class="font-semibold text-faint">Endpoint</span><span class="max-w-[190px] truncate font-semibold text-ink">{{ $config->base_url ?: 'Belum diatur' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="font-semibold text-faint">API key</span><span class="font-semibold {{ $config->api_key ? 'text-emerald-600' : 'text-amber-600' }}">{{ $config->api_key ? 'Tersimpan (terenkripsi)' : 'Belum diatur' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="font-semibold text-faint">Timeout / retry</span><span class="font-semibold text-ink">{{ $config->settings['timeout'] ?? 15 }}s / {{ $config->settings['retry'] ?? 3 }}x</span></div>
                            <div class="flex justify-between gap-2"><span class="font-semibold text-faint">Validasi terakhir</span><span class="font-semibold text-ink">{{ $config->last_tested_at?->format('d/m H:i') ?? '—' }}</span></div>
                        </div>

                        @can('integrations.manage')
                            <div class="mt-3 flex flex-wrap gap-1.5 border-t border-line pt-3">
                                <button type="button" class="btn-secondary btn-sm"
                                        @click="editIntegration = @js(['id' => $config->id, 'name' => $config->name, 'base_url' => $config->base_url, 'type' => $config->type, 'is_active' => $config->is_active, 'timeout' => $config->settings['timeout'] ?? 15, 'retry' => $config->settings['retry'] ?? 3])">
                                    <x-icon name="edit" class="h-3 w-3" /> Atur
                                </button>
                                <form method="POST" action="{{ route('integrations.test', $config) }}">@csrf<button class="btn-soft btn-sm">Validasi</button></form>
                                <form method="POST" action="{{ route('integrations.toggle', $config) }}">@csrf<button class="btn-ghost btn-sm">{{ $config->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 pb-3 pt-5">
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">Log pertukaran data terbaru</h2>
                        <p class="text-[10.5px] font-medium text-faint">Request, response, status, dan error tersimpan.</p>
                    </div>
                    <a href="{{ route('integrations.logs') }}" class="chip hover:text-primary-600">Semua log</a>
                </div>
                @if ($logs->isEmpty())
                    <x-empty-state title="Belum ada log" description="Log akan tercatat setelah konfigurasi diuji atau webhook diterima." icon="plug" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Waktu</th><th>Integrasi</th><th>Arah</th><th>Endpoint</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr>
                                        <td class="text-[10px]">{{ $log->created_at?->format('d/m H:i') }}</td>
                                        <td class="text-[10.5px] font-semibold">{{ $log->config?->name ?? 'Webhook' }}</td>
                                        <td><span class="badge bg-[#f4f5fa] text-muted">{{ $log->direction }}</span></td>
                                        <td class="max-w-[200px] truncate text-[10px]">{{ $log->method }} {{ $log->endpoint }}</td>
                                        <td>
                                            @if ($log->status === 'success' || $log->status === 'validated')
                                                <x-badge status="terverifikasi" :label="ucfirst($log->status)" />
                                            @elseif ($log->status === 'failed' || $log->status === 'incomplete')
                                                <x-badge status="batal" :label="ucfirst($log->status)" />
                                            @else
                                                <x-badge status="menunggu" :label="ucfirst($log->status)" />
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

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">API untuk sistem eksternal</h3>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-muted">Autentikasi token Sanctum dengan scope terbatas.</p>
                <div class="mt-3 space-y-2">
                    @foreach ([
                        ['POST', '/api/v1/auth/token', 'Menerbitkan bearer token'],
                        ['GET', '/api/v1/patients', 'Daftar pasien (patients:read)'],
                        ['GET', '/api/v1/visits/{id}', 'Detail kunjungan (visits:read)'],
                        ['POST', '/api/v1/webhooks/integration', 'Update status resep/hasil (integrations:write)'],
                    ] as [$method, $path, $desc])
                        <div class="rounded-lg border border-line p-2.5">
                            <div class="flex items-center gap-2">
                                <span class="badge {{ $method === 'GET' ? 'bg-blue-50 text-blue-700' : 'bg-emerald-50 text-emerald-700' }}">{{ $method }}</span>
                                <code class="text-[9.5px] font-bold text-ink">{{ $path }}</code>
                            </div>
                            <p class="mt-1 text-[9px] font-medium text-faint">{{ $desc }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-[9px] font-medium text-faint">Base URL: <code class="font-bold">{{ url('/api/v1') }}</code></p>
            </div>

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Model keamanan</h3>
                <ul class="mt-2.5 space-y-2 text-[10px] font-medium leading-relaxed text-muted">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> API key disimpan terenkripsi di database.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Token dibatasi scope per kebutuhan sistem.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Semua request/response dicatat pada integration_logs.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Retry melalui queue (rencana Tahap 2).</li>
                </ul>
            </div>
        </aside>

        @can('integrations.manage')
            <template x-if="editIntegration">
                <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                    <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="editIntegration = null"></div>
                    <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-[15px] font-extrabold text-ink">Konfigurasi integrasi</h3>
                                <p class="text-[10.5px] font-medium text-faint" x-text="editIntegration?.type"></p>
                            </div>
                            <button type="button" @click="editIntegration = null" class="text-faint hover:text-ink"><x-icon name="x" class="h-4 w-4" /></button>
                        </div>
                        <form method="POST" :action="'{{ url('/integrasi') }}/' + editIntegration?.id" class="mt-4 space-y-2.5">
                            @csrf
                            @method('PUT')
                            <div><label class="label">Nama integrasi</label><input name="name" x-model="editIntegration.name" class="input" required></div>
                            <div><label class="label">Base URL</label><input name="base_url" x-model="editIntegration.base_url" class="input" placeholder="https://api.example.com/v1"></div>
                            <div>
                                <label class="label">API key <span class="font-medium text-faint">(kosongkan untuk mempertahankan)</span></label>
                                <input name="api_key" class="input" autocomplete="new-password" placeholder="••••••••">
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><label class="label">Timeout (detik)</label><input type="number" name="timeout" x-model.number="editIntegration.timeout" min="1" max="60" class="input"></div>
                                <div><label class="label">Retry</label><input type="number" name="retry" x-model.number="editIntegration.retry" min="0" max="5" class="input"></div>
                            </div>
                            <label class="flex items-center gap-2 text-[11px] font-semibold">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" x-model="editIntegration.is_active" class="rounded border-line text-primary-600"> Integrasi aktif
                            </label>
                            <div class="flex justify-end gap-2 pt-2">
                                <button type="button" class="btn-secondary" @click="editIntegration = null">Batal</button>
                                <button class="btn-primary">Simpan Konfigurasi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        @endcan
    </div>
</x-app-layout>