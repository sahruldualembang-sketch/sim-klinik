<x-app-layout>
    <x-slot name="title">Rekam Medis · {{ $visit->patient?->name }}</x-slot>

    @php
        $revisionFields = [
            'subjective' => 'Subjective', 'objective' => 'Objective', 'assessment' => 'Assessment',
            'plan' => 'Plan', 'diagnosis' => 'Diagnosis', 'icd10_code' => 'ICD-10',
            'physical_exam' => 'Pemeriksaan fisik', 'disease_history' => 'Riwayat penyakit',
            'notes' => 'Catatan dokter', 'follow_up_date' => 'Kontrol', 'status' => 'Status',
        ];
    @endphp

    <x-page-header :title="'Rekam Medis · '.$visit->patient?->name" :subtitle="'Antrean '.$visit->queue_code.' · '.$visit->polyclinic?->name.' · '.$visit->visit_date?->locale('id')->translatedFormat('j F Y')">
        <x-slot name="actions">
            <a href="{{ route('medical-records.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Daftar</a>
            @can('medical-records.update')
                <a href="{{ route('medical-records.edit', $visit) }}" class="btn-secondary"><x-icon name="edit" class="h-4 w-4" /> {{ $record ? 'Edit RME' : 'Isi RME' }}</a>
            @endcan
            @can('prescriptions.create')
                <a href="{{ route('prescriptions.create', ['visit_id' => $visit->id]) }}" class="btn-primary"><x-icon name="pill" class="h-4 w-4" /> Buat Resep</a>
            @endcan
            @can('medical-records.update')
                <a href="{{ route('referrals.create', ['visit_id' => $visit->id]) }}" class="btn-secondary"><x-icon name="arrow-up-right" class="h-4 w-4" /> Rujuk Pasien</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            @if (! $record)
                <div class="card">
                    <x-empty-state title="Rekam medis belum diisi" description="Dokter belum mengisi catatan pemeriksaan untuk kunjungan ini." icon="clipboard">
                        <x-slot name="action">
                            @can('medical-records.update')
                                <a href="{{ route('medical-records.edit', $visit) }}" class="btn-primary">Isi Rekam Medis</a>
                            @endcan
                        </x-slot>
                    </x-empty-state>
                </div>
            @else
                <div class="card card-pad">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-50 text-primary-600"><x-icon name="clipboard" class="h-5 w-5" /></span>
                            <div>
                                <h2 class="text-[14px] font-extrabold text-ink">Catatan pemeriksaan</h2>
                                <p class="text-[10px] font-medium text-faint">
                                    {{ $record->doctor?->user?->name ?? 'Dokter' }} · {{ $record->updated_at?->locale('id')->translatedFormat('j M Y, H:i') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($record->status === 'final')
                                <x-badge status="terverifikasi" label="Final" />
                            @else
                                <x-badge status="diproses" label="Draft" />
                            @endif
                            <x-badge :status="$visit->status" />
                        </div>
                    </div>

                    <div class="mt-5 space-y-4">
                        @foreach ([
                            ['S', 'Subjective · Keluhan & riwayat', $record->subjective],
                            ['O', 'Objective · Pemeriksaan fisik', $record->objective ?: $record->physical_exam],
                            ['A', 'Assessment · Penilaian klinis', $record->assessment],
                            ['P', 'Plan · Rencana tindak lanjut', $record->plan],
                        ] as [$letter, $label, $value])
                            <div class="rounded-xl border border-line bg-[#fafbfe] p-4">
                                <p class="flex items-center gap-2 text-[10px] font-extrabold uppercase tracking-wider text-primary-700">
                                    <span class="grid h-5 w-5 place-items-center rounded bg-primary-600 text-[9px] text-white">{{ $letter }}</span>
                                    {{ $label }}
                                </p>
                                <p class="mt-2 whitespace-pre-line text-[11.5px] font-medium leading-relaxed text-ink/85">{{ $value ?: 'Tidak diisi.' }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if ($record->diagnosis || $record->icd10_code)
                        <div class="mt-4 rounded-xl border border-primary-200 bg-primary-50 p-4">
                            <p class="text-[9.5px] font-bold uppercase tracking-widest text-primary-500">Diagnosis utama</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                <p class="text-[14px] font-extrabold text-primary-900">{{ $record->diagnosis ?: 'Belum ditentukan' }}</p>
                                @if ($record->icd10_code)
                                    <span class="badge bg-white text-primary-700">ICD-10 · {{ $record->icd10_code }}</span>
                                @endif
                            </div>
                            @if ($record->follow_up_date)
                                <p class="mt-2 text-[10.5px] font-semibold text-primary-700">Jadwal kontrol: {{ $record->follow_up_date->locale('id')->translatedFormat('l, j F Y') }}</p>
                            @endif
                        </div>
                    @endif

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @if ($record->disease_history)
                            <div class="rounded-xl border border-line p-3.5">
                                <p class="text-[9.5px] font-bold uppercase tracking-wider text-faint">Riwayat penyakit</p>
                                <p class="mt-1 text-[11px] font-medium leading-relaxed text-ink/80">{{ $record->disease_history }}</p>
                            </div>
                        @endif
                        @if ($record->notes)
                            <div class="rounded-xl border border-line p-3.5">
                                <p class="text-[9.5px] font-bold uppercase tracking-wider text-faint">Catatan dokter</p>
                                <p class="mt-1 text-[11px] font-medium leading-relaxed text-ink/80">{{ $record->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Revisions -->
                <div class="card card-pad">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-[13.5px] font-extrabold text-ink">Riwayat revisi & adendum</h2>
                            <p class="text-[10.5px] font-medium text-faint">Jejak perubahan terkunci dan tidak dapat dihapus.</p>
                        </div>
                        <span class="badge bg-[#f4f5fa] text-muted">{{ $record->revisions->count() }} revisi</span>
                    </div>

                    @if ($record->revisions->isEmpty())
                        <div class="mt-4 rounded-xl border border-dashed border-line px-4 py-6 text-center">
                            <x-icon name="shield" class="mx-auto h-6 w-6 text-faint" />
                            <p class="mt-2 text-[11px] font-semibold text-muted">Belum ada revisi. Rekam medis asli tetap utuh.</p>
                        </div>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($record->revisions as $revision)
                                <div class="rounded-xl border border-amber-100 bg-amber-50/50 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-[11.5px] font-extrabold text-amber-800">{{ $revision->reason }}</p>
                                        <p class="text-[9.5px] font-semibold text-amber-600">{{ $revision->user?->name ?? 'Sistem' }} · {{ $revision->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                                    </div>
                                    <div class="mt-2.5 space-y-1.5">
                                        @foreach ($revisionFields as $field => $label)
                                            @php
                                                $old = $revision->snapshot[$field] ?? null;
                                                $new = $record->{$field};
                                                $new = $new instanceof \DateTimeInterface ? $new->format('Y-m-d') : $new;
                                                $old = $old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old;
                                            @endphp
                                            @if ((string) $old !== (string) $new && ($old !== null || $new !== null))
                                                <div class="grid grid-cols-[90px_1fr] gap-2 text-[10px]">
                                                    <span class="font-bold text-amber-700">{{ $label }}</span>
                                                    <span class="font-medium text-ink/70">
                                                        <span class="text-red-500 line-through">{{ \Illuminate\Support\Str::limit((string) ($old ?: '—'), 80) }}</span>
                                                        <x-icon name="chevron-right" class="mx-1 inline h-2.5 w-2.5 text-faint" />
                                                        <span class="font-semibold text-emerald-700">{{ \Illuminate\Support\Str::limit((string) ($new ?: '—'), 80) }}</span>
                                                    </span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-5 pb-2 pt-4">
                        <h3 class="text-[12.5px] font-extrabold text-ink">Resep</h3>
                        @can('prescriptions.create')
                            <a href="{{ route('prescriptions.create', ['visit_id' => $visit->id]) }}" class="text-[10px] font-bold text-primary-600">+ Buat</a>
                        @endcan
                    </div>
                    @forelse ($visit->prescriptions as $prescription)
                        <div class="flex items-center justify-between border-t border-line px-5 py-3">
                            <div>
                                <p class="text-[10.5px] font-bold text-ink">{{ $prescription->no_resep }}</p>
                                <p class="text-[9px] font-medium text-faint">{{ $prescription->items->count() }} item · {{ $prescription->created_at->format('H:i') }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-badge :status="$prescription->status" />
                                @can('prescriptions.view')
                                    <a href="{{ route('prescriptions.show', $prescription) }}" class="btn-ghost btn-sm">Lihat</a>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <p class="px-5 pb-5 text-[10.5px] font-medium text-muted">Belum ada resep.</p>
                    @endforelse
                </div>

                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-5 pb-2 pt-4">
                        <h3 class="text-[12.5px] font-extrabold text-ink">Pemeriksaan penunjang</h3>
                        @can('supporting.create')
                            <a href="{{ route('supporting.create', ['visit_id' => $visit->id]) }}" class="text-[10px] font-bold text-primary-600">+ Minta</a>
                        @endcan
                    </div>
                    @forelse ($visit->supportingRequests as $supporting)
                        <div class="flex items-center justify-between border-t border-line px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-[10.5px] font-bold text-ink">{{ $supporting->examination_name }}</p>
                                <p class="text-[9px] font-medium text-faint">{{ $supporting->type_label }} · {{ $supporting->no_permintaan }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-badge :status="$supporting->status" />
                                @can('supporting.view')
                                    <a href="{{ route('supporting.show', $supporting) }}" class="btn-ghost btn-sm">Lihat</a>
                                @endcan
                            </div>
                        </div>
                    @empty
                        <p class="px-5 pb-5 text-[10.5px] font-medium text-muted">Belum ada permintaan.</p>
                    @endforelse
                </div>

                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-5 pb-2 pt-4">
                        <h3 class="text-[12.5px] font-extrabold text-ink">Rujukan pasien</h3>
                        @can('medical-records.update')
                            <a href="{{ route('referrals.create', ['visit_id' => $visit->id]) }}" class="text-[10px] font-bold text-primary-600">+ Rujuk</a>
                        @endcan
                    </div>
                    @forelse ($visit->referrals as $referral)
                        <div class="flex items-center justify-between border-t border-line px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-[10.5px] font-bold text-ink">
                                    {{ $referral->type === 'internal' ? ($referral->targetPolyclinic?->name ?? 'Poli') : $referral->external_facility }}
                                </p>
                                <p class="text-[9px] font-medium text-faint">
                                    {{ $referral->type === 'internal' ? 'Internal' : 'Eksternal' }} · {{ $referral->no_rujukan }}
                                    @if ($referral->targetVisit)
                                        · Antrean {{ $referral->targetVisit->queue_code }}
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('referrals.pdf', $referral) }}" target="_blank" class="btn-ghost btn-sm">PDF</a>
                        </div>
                    @empty
                        <p class="px-5 pb-5 text-[10.5px] font-medium text-muted">Belum ada rujukan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-primary-600 text-[11px] font-extrabold text-white">{{ initials($visit->patient?->name) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-[13px] font-extrabold text-ink">{{ $visit->patient?->name }}</p>
                        <p class="text-[10px] font-bold text-primary-600">{{ $visit->patient?->no_rm }}</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-2 text-[10.5px]">
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Usia / JK</dt><dd class="font-bold">{{ $visit->patient?->age }} thn · {{ $visit->patient?->gender_label }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Poli</dt><dd class="font-bold">{{ $visit->polyclinic?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Dokter</dt><dd class="max-w-[140px] text-right font-bold">{{ $visit->doctor?->user?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Check-in</dt><dd class="font-bold">{{ $visit->check_in_at?->format('H:i') ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="font-semibold text-faint">Status</dt><dd><x-badge :status="$visit->status" /></dd></div>
                </dl>
                @if ($visit->patient?->allergies && strtolower($visit->patient->allergies) !== 'tidak ada')
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] font-semibold text-amber-700">Alergi: {{ $visit->patient->allergies }}</div>
                @endif
                @can('patients.view')
                    <a href="{{ route('patients.show', $visit->patient) }}" class="btn-secondary mt-3 w-full">Profil pasien</a>
                @endcan
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <h3 class="text-[12.5px] font-extrabold text-ink">Tanda vital</h3>
                    @can('vitals.create')
                        <a href="{{ route('vitals.create', $visit) }}" class="text-[10px] font-bold text-primary-600">+ Catat</a>
                    @endcan
                </div>
                @if ($visit->latestVitalSign)
                    @php $vital = $visit->latestVitalSign; @endphp
                    <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">TD</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->blood_pressure }}</p></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">Suhu</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->temperature }}°</p></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">Nadi</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->pulse }}</p></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">RR</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->respiration }}</p></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">BB</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->weight }}</p></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2"><p class="text-[8.5px] font-bold uppercase text-faint">BMI</p><p class="mt-0.5 text-[11px] font-extrabold">{{ $vital->bmi }}</p></div>
                    </div>
                    <p class="mt-2 text-[9px] font-medium text-faint">Diperbarui {{ $vital->recorded_at?->locale('id')->translatedFormat('j M, H:i') }}</p>
                @else
                    <p class="mt-3 text-[10.5px] font-medium text-muted">Belum dicatat.</p>
                @endif
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between px-5 pb-2 pt-4">
                    <h3 class="text-[12.5px] font-extrabold text-ink">Tindakan</h3>
                    @can('procedures.view')
                        <a href="{{ route('procedures.manage', $visit) }}" class="text-[10px] font-bold text-primary-600">Kelola</a>
                    @endcan
                </div>
                @forelse ($visit->procedures as $procedure)
                    <div class="flex items-center justify-between border-t border-line px-5 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-[10.5px] font-semibold">{{ $procedure->service?->name }}</p>
                            <p class="text-[9px] font-medium text-faint">{{ $procedure->qty }}x · {{ rupiah($procedure->unit_price) }}</p>
                        </div>
                        <span class="text-[10.5px] font-extrabold">{{ rupiah($procedure->subtotal) }}</span>
                    </div>
                @empty
                    <p class="px-5 pb-5 text-[10.5px] font-medium text-muted">Belum ada tindakan.</p>
                @endforelse
                @if ($visit->procedures->isNotEmpty())
                    <div class="flex items-center justify-between border-t border-line bg-[#fafbfe] px-5 py-2.5">
                        <span class="text-[10px] font-bold uppercase text-faint">Total</span>
                        <span class="text-[11.5px] font-extrabold text-primary-700">{{ rupiah($visit->procedures->sum('subtotal')) }}</span>
                    </div>
                @endif
            </div>

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Tagihan</h3>
                @if ($visit->invoice)
                    <div class="mt-2 flex items-center justify-between">
                        <div>
                            <p class="text-[11px] font-bold">{{ $visit->invoice->no_invoice }}</p>
                            <p class="text-[10px] font-medium text-faint">{{ rupiah($visit->invoice->grand_total) }}</p>
                        </div>
                        <x-badge :status="$visit->invoice->status" />
                    </div>
                    @can('invoices.view')
                        <a href="{{ route('cashier.show', $visit->invoice) }}" class="btn-secondary mt-3 w-full">Buka kasir</a>
                    @endcan
                @else
                    <p class="mt-2 text-[10.5px] font-medium text-muted">Tagihan belum dibuat.</p>
                    @can('invoices.create')
                        <form method="POST" action="{{ route('cashier.generate', $visit) }}" class="mt-3">
                            @csrf
                            <button class="btn-soft w-full">Buat Tagihan</button>
                        </form>
                    @endcan
                @endif
            </div>
        </aside>
    </div>
</x-app-layout>