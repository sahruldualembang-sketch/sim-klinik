<x-app-layout>
    <x-slot name="title">Log Integrasi</x-slot>

    <x-page-header title="Log Integrasi" subtitle="Jejak pertukaran data dengan sistem eksternal.">
        <x-slot name="actions">
            <a href="{{ route('integrations.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Integrasi</a>
        </x-slot>
    </x-page-header>

    <div class="card mb-4 p-4">
        <form method="GET" action="{{ route('integrations.logs') }}" class="flex flex-wrap items-end gap-2.5">
            <div>
                <label class="label">Integrasi</label>
                <select name="config" class="input w-[200px]">
                    <option value="">Semua</option>
                    @foreach ($configs as $config)
                        <option value="{{ $config->id }}" @selected((string) request('config') === (string) $config->id)>{{ $config->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Status</label>
                <select name="status" class="input w-[160px]">
                    <option value="">Semua</option>
                    @foreach (['success', 'validated', 'failed', 'incomplete', 'pending'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
            <a href="{{ route('integrations.logs') }}" class="btn-ghost">Reset</a>
        </form>
    </div>

    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <x-empty-state title="Belum ada log" description="Belum ada pertukaran data yang tercatat." icon="file" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Waktu</th><th>Integrasi</th><th>Arah</th><th>Request</th><th>Status</th><th>Pesan</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-[10px]">{{ $log->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                                <td class="text-[10.5px] font-semibold">{{ $log->config?->name ?? 'Webhook / manual' }}</td>
                                <td><span class="badge bg-[#f4f5fa] text-muted">{{ $log->direction }}</span></td>
                                <td class="max-w-[240px]">
                                    <p class="truncate text-[10px] font-bold">{{ $log->method }} {{ $log->endpoint }}</p>
                                    <p class="text-[9px] text-faint">HTTP {{ $log->status_code ?? '—' }} · retry {{ $log->retry_count }}</p>
                                </td>
                                <td>
                                    @if (in_array($log->status, ['success', 'validated'], true))
                                        <x-badge status="terverifikasi" :label="ucfirst($log->status)" />
                                    @elseif (in_array($log->status, ['failed', 'incomplete'], true))
                                        <x-badge status="batal" :label="ucfirst($log->status)" />
                                    @else
                                        <x-badge status="menunggu" :label="ucfirst($log->status)" />
                                    @endif
                                </td>
                                <td class="max-w-[200px] truncate text-[10px] text-muted">{{ $log->error_message ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
</x-app-layout>