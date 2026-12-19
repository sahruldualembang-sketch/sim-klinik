<x-app-layout>
    <x-slot name="title">Rujukan Pasien</x-slot>

    <x-page-header title="Rujukan Pasien" subtitle="Kelola rujukan internal antar poli dan rujukan eksternal ke rumah sakit lain.">
        <x-slot name="actions">
            @can('medical-records.update')
                <a href="{{ route('referrals.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Buat Rujukan</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total rujukan" :value="$stats['total']" icon="clipboard" hint="semua waktu" />
        <x-stat-card label="Rujukan internal" :value="$stats['internal']" icon="building" hint="antar poli klinik" />
        <x-stat-card label="Rujukan eksternal" :value="$stats['eksternal']" icon="external" hint="faskes / RS lain" />
        <x-stat-card label="Rujukan hari ini" :value="$stats['today']" icon="calendar" hint="dibuat hari ini" />
    </div>

    <div class="card mb-4 p-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="rounded-xl bg-[#f4f5fa] p-1">
                <a href="{{ route('referrals.index') }}" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ ! $type ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">Semua</a>
                <a href="{{ route('referrals.index', ['type' => 'internal']) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $type === 'internal' ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">Internal (Antar Poli)</a>
                <a href="{{ route('referrals.index', ['type' => 'eksternal']) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-[11px] font-bold transition {{ $type === 'eksternal' ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600' }}">Eksternal (RS Lain)</a>
            </div>

            <form method="GET" action="{{ route('referrals.index') }}" class="flex flex-wrap items-end gap-2">
                @if ($type)
                    <input type="hidden" name="type" value="{{ $type }}">
                @endif
                <div class="min-w-[220px]">
                    <label class="label">Cari</label>
                    <input name="q" value="{{ $q }}" type="search" class="input" placeholder="No. rujukan, pasien, RS…">
                </div>
                <button class="btn-primary">Cari</button>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        @if ($referrals->isEmpty())
            <x-empty-state title="Belum ada rujukan" description="Rujukan internal antar poli maupun rujukan ke RS lain akan tampil di sini." icon="clipboard" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Rujukan</th>
                            <th>Pasien</th>
                            <th>Jenis</th>
                            <th>Asal → Tujuan</th>
                            <th>Alasan Rujukan</th>
                            <th>Tanggal</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($referrals as $referral)
                            <tr>
                                <td>
                                    <p class="text-[10.5px] font-extrabold">{{ $referral->no_rujukan }}</p>
                                    @if ($referral->targetVisit)
                                        <span class="badge mt-1 bg-primary-50 text-primary-700">
                                            Antrean {{ $referral->targetVisit->queue_code }} · {{ $referral->targetVisit->status_label }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <p class="text-[11.5px] font-bold">{{ $referral->patient?->name }}</p>
                                    <p class="text-[9.5px] font-semibold text-faint">{{ $referral->patient?->no_rm }}</p>
                                </td>
                                <td>
                                    <span @class([
                                        'badge',
                                        'bg-indigo-50 text-indigo-700' => $referral->type === 'internal',
                                        'bg-amber-50 text-amber-700' => $referral->type === 'eksternal',
                                    ])>{{ $referral->type === 'internal' ? 'Internal' : 'Eksternal' }}</span>
                                </td>
                                <td>
                                    <p class="text-[11px] font-semibold">
                                        {{ $referral->fromPolyclinic?->name }} →
                                        @if ($referral->type === 'internal')
                                            {{ $referral->targetPolyclinic?->name }}
                                        @else
                                            {{ $referral->external_facility }}
                                        @endif
                                    </p>
                                    <p class="text-[9.5px] font-medium text-faint">
                                        @if ($referral->type === 'internal')
                                            {{ $referral->targetDoctor?->user?->name ?? 'Dokter ditentukan di poli' }}
                                        @else
                                            {{ $referral->external_department ?: 'Faskes rujukan' }}
                                        @endif
                                    </p>
                                </td>
                                <td class="max-w-[240px] text-[10.5px] text-muted">{{ \Illuminate\Support\Str::limit($referral->reason, 80) }}</td>
                                <td class="text-[10.5px]">{{ $referral->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('medical-records.show', $referral->visit_id) }}" class="btn-ghost btn-sm">RME</a>
                                        <a href="{{ route('referrals.pdf', $referral) }}" target="_blank" class="btn-soft btn-sm">Surat PDF</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-4 py-3">{{ $referrals->links() }}</div>
        @endif
    </div>
</x-app-layout>
