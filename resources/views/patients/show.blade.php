<x-app-layout>
    <x-slot name="title">{{ $patient->name }}</x-slot>

    <x-page-header :title="$patient->name" :subtitle="'No. RM '.$patient->no_rm.' · Terdaftar '.$patient->created_at->locale('id')->translatedFormat('j F Y')">
        <x-slot name="actions">
            <a href="{{ route('patients.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Data Pasien</a>
            @if ($patient->trashed())
                @can('patients.delete')
                    <form method="POST" action="{{ route('patients.restore', $patient->id) }}" onsubmit="return confirm('Pulihkan data pasien ini?')">
                        @csrf
                        <button class="btn-primary"><x-icon name="refresh" class="h-4 w-4" /> Pulihkan Pasien</button>
                    </form>
                @endcan
            @else
                @can('patients.update')
                    <a href="{{ route('patients.edit', $patient) }}" class="btn-secondary"><x-icon name="edit" class="h-4 w-4" /> Edit</a>
                @endcan
                @can('registrations.create')
                    <a href="{{ route('registrations.create', ['patient_id' => $patient->id]) }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Daftarkan Kunjungan</a>
                @endcan
                @can('patients.delete')
                    <form method="POST" action="{{ route('patients.destroy', $patient) }}" onsubmit="return confirm('Arsipkan data pasien ini? Riwayat kunjungan tetap tersimpan.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-secondary text-red-600"><x-icon name="trash" class="h-4 w-4" /> Arsipkan</button>
                    </form>
                @endcan
            @endif
        </x-slot>
    </x-page-header>

    @if ($patient->trashed())
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
            <div>
                <p class="text-[11.5px] font-extrabold text-amber-800">Pasien diarsipkan</p>
                <p class="text-[11px] font-medium text-amber-700">Data ini tidak muncul pada daftar aktif dan tidak dapat didaftarkan pada kunjungan baru sampai dipulihkan. Riwayat medis tetap utuh.</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="stat-card">
                    <p class="text-[10.5px] font-semibold text-muted">Total kunjungan</p>
                    <p class="mt-1.5 text-[24px] font-extrabold leading-none">{{ $patient->visits->count() }}</p>
                    <p class="mt-2 text-[10px] font-medium text-faint">ditampilkan maks. 20 terakhir</p>
                </div>
                <div class="stat-card">
                    <p class="text-[10.5px] font-semibold text-muted">Kunjungan terakhir</p>
                    <p class="mt-1.5 text-[15px] font-extrabold leading-tight">{{ $patient->visits->first()?->visit_date?->locale('id')->translatedFormat('j M Y') ?? 'Belum ada' }}</p>
                    <p class="mt-2 text-[10px] font-medium text-faint">{{ $patient->visits->first()?->polyclinic?->name ?? '—' }}</p>
                </div>
                <div class="stat-card">
                    <p class="text-[10.5px] font-semibold text-muted">Total tagihan</p>
                    <p class="mt-1.5 text-[17px] font-extrabold leading-none">{{ rupiah($invoices->sum('grand_total')) }}</p>
                    <p class="mt-2 text-[10px] font-medium text-faint">{{ $invoices->count() }} tagihan terakhir</p>
                </div>
                <div class="stat-card">
                    <p class="text-[10.5px] font-semibold text-muted">Golongan darah</p>
                    <p class="mt-1.5 text-[24px] font-extrabold leading-none">{{ $patient->blood_type ?: '—' }}</p>
                    <p class="mt-2 text-[10px] font-medium text-faint">{{ $patient->gender_label }} · {{ $patient->age }} tahun</p>
                </div>
            </div>

            @if ($patient->allergies && strtolower($patient->allergies) !== 'tidak ada')
                <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                    <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                    <div>
                        <p class="text-[11.5px] font-extrabold text-amber-800">Perhatian alergi</p>
                        <p class="text-[11px] font-medium text-amber-700">{{ $patient->allergies }}</p>
                    </div>
                </div>
            @endif

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 pb-3 pt-5 sm:px-6">
                    <div>
                        <h2 class="text-[14px] font-extrabold text-ink">Riwayat kunjungan</h2>
                        <p class="text-[10.5px] font-medium text-faint">20 kunjungan terakhir pasien.</p>
                    </div>
                    @can('registrations.view')
                        <a href="{{ route('registrations.index', ['q' => $patient->name]) }}" class="chip hover:text-primary-600">Lihat pendaftaran</a>
                    @endcan
                </div>
                @if ($patient->visits->isEmpty())
                    <x-empty-state title="Belum ada kunjungan" description="Pasien ini belum pernah terdaftar pada kunjungan." icon="calendar" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Antrean</th>
                                    <th>Poli / Dokter</th>
                                    <th>Status</th>
                                    <th>Tagihan</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($patient->visits as $visit)
                                    <tr>
                                        <td>
                                            <p class="text-[11.5px] font-bold">{{ $visit->visit_date?->locale('id')->translatedFormat('j M Y') }}</p>
                                            <p class="text-[10px] font-medium text-faint">{{ $visit->no_kunjungan }}</p>
                                        </td>
                                        <td><span class="badge bg-primary-50 text-primary-700">{{ $visit->queue_code }}</span></td>
                                        <td>
                                            <p class="text-[11.5px] font-semibold">{{ $visit->polyclinic?->name }}</p>
                                            <p class="text-[10px] font-medium text-faint">{{ $visit->doctor?->user?->name ?? '—' }}</p>
                                        </td>
                                        <td><x-badge :status="$visit->status" /></td>
                                        <td>
                                            @if ($visit->invoice)
                                                <x-badge :status="$visit->invoice->status" />
                                            @else
                                                <span class="text-[10px] font-medium text-faint">Belum dibuat</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @can('medical-records.view')
                                                <a href="{{ route('medical-records.show', $visit) }}" class="btn-ghost btn-sm">Rekam</a>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @can('medical-records.view')
                <div class="card overflow-hidden">
                    <div class="px-5 pb-3 pt-5 sm:px-6">
                        <h2 class="text-[14px] font-extrabold text-ink">Riwayat rekam medis</h2>
                        <p class="text-[10.5px] font-medium text-faint">Diagnosis dan rencana tindak lanjut terakhir.</p>
                    </div>
                    @if ($records->isEmpty())
                        <x-empty-state title="Belum ada rekam medis" description="Rekam medis akan tampil setelah dokter mengisi pemeriksaan." icon="clipboard" />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($records as $record)
                                <div class="flex flex-wrap items-start gap-3 px-5 py-3.5 sm:px-6">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon name="clipboard" class="h-4 w-4" /></span>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-[12px] font-extrabold text-ink">{{ $record->diagnosis ?: 'Belum ada diagnosis' }}</p>
                                            @if ($record->icd10_code)<span class="badge bg-[#f4f5fa] text-muted">{{ $record->icd10_code }}</span>@endif
                                            @if ($record->status === 'final')<x-badge status="terverifikasi" label="Final" />@endif
                                        </div>
                                        <p class="mt-0.5 text-[10.5px] font-medium text-faint">
                                            {{ $record->visit?->visit_date?->locale('id')->translatedFormat('j M Y') }} · {{ $record->doctor?->user?->name ?? 'Dokter' }} · {{ $record->visit?->polyclinic?->name }}
                                        </p>
                                        <p class="mt-1 line-clamp-2 text-[11px] font-medium leading-relaxed text-muted">{{ $record->assessment ?: $record->subjective }}</p>
                                    </div>
                                    <a href="{{ route('medical-records.show', $record->visit) }}" class="btn-secondary btn-sm">Buka RME</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endcan
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <div class="flex items-center gap-3">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-primary-600 text-[16px] font-extrabold text-white shadow-primary">{{ initials($patient->name) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-[14px] font-extrabold text-ink">{{ $patient->name }}</p>
                        <p class="text-[10.5px] font-bold text-primary-600">{{ $patient->no_rm }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-3 text-[11px]">
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">NIK</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->nik ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Tanggal lahir</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->birth_date?->locale('id')->translatedFormat('j F Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Usia</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->age }} tahun</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Jenis kelamin</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->gender_label }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Telepon</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->phone ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Email</dt>
                        <dd class="max-w-[180px] truncate text-right font-semibold text-ink">{{ $patient->email ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">No. BPJS</dt>
                        <dd class="text-right font-semibold text-ink">{{ $patient->bpjs_number ?: '—' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="font-semibold text-faint">Status</dt>
                        <dd class="text-right">
                            @if ($patient->is_active)
                                <x-badge status="aktif" label="Aktif" />
                            @else
                                <x-badge status="nonaktif" label="Nonaktif" />
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-line pt-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-faint">Alamat</p>
                    <p class="mt-1 text-[11px] font-medium leading-relaxed text-ink/80">{{ $patient->address ?: 'Alamat belum diisi.' }}{{ $patient->city ? ', '.$patient->city : '' }}</p>
                </div>

                @if ($patient->responsible_name)
                    <div class="mt-4 border-t border-line pt-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-faint">Penanggung jawab</p>
                        <p class="mt-1 text-[11.5px] font-bold text-ink">{{ $patient->responsible_name }}</p>
                        <p class="text-[10.5px] font-medium text-muted">{{ $patient->responsible_relation }} · {{ $patient->responsible_phone }}</p>
                    </div>
                @endif

                @unless ($patient->trashed())
                    @can('patients.update')
                        <a href="{{ route('patients.edit', $patient) }}" class="btn-secondary mt-4 w-full">Edit data pasien</a>
                    @endcan
                @endunless
            </div>

            @can('invoices.view')
                <div class="card overflow-hidden">
                    <div class="px-5 pb-3 pt-5">
                        <h2 class="text-[13px] font-extrabold text-ink">Tagihan terakhir</h2>
                    </div>
                    @if ($invoices->isEmpty())
                        <x-empty-state title="Belum ada tagihan" icon="receipt" />
                    @else
                        <div class="divide-y divide-line">
                            @foreach ($invoices->take(6) as $invoice)
                                <div class="flex items-center justify-between gap-2 px-5 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-[11px] font-bold text-ink">{{ $invoice->no_invoice }}</p>
                                        <p class="text-[9.5px] font-medium text-faint">{{ $invoice->visit?->visit_date?->format('d/m/Y') }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-[11px] font-extrabold text-ink">{{ rupiah($invoice->grand_total) }}</p>
                                        <x-badge :status="$invoice->status" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endcan
        </aside>
    </div>
</x-app-layout>