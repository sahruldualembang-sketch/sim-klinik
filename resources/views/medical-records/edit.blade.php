<x-app-layout>
    <x-slot name="title">Isi Rekam Medis</x-slot>

    @php
        $isFinal = $record && $record->status === 'final';
        $action = route('medical-records.update', $visit);
    @endphp

    <x-page-header :title="'Rekam Medis · '.$visit->patient?->name" :subtitle="'Antrean '.$visit->queue_code.' · '.$visit->polyclinic?->name.' · '.$visit->visit_date?->locale('id')->translatedFormat('j F Y')">
        <x-slot name="actions">
            <a href="{{ route('medical-records.show', $visit) }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    @if ($isFinal)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
            <div>
                <p class="text-[11.5px] font-extrabold text-amber-800">Rekam medis sudah final</p>
                <p class="text-[10.5px] font-medium leading-relaxed text-amber-700">Perubahan akan disimpan sebagai adendum. Nilai lama tetap tersimpan di riwayat revisi dan tidak dihapus.</p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ $action }}" class="grid grid-cols-1 gap-4 xl:grid-cols-3"
          x-data="{ status: @js((string) old('status', $record->status ?? 'final')), finalExists: {{ $isFinal ? 'true' : 'false' }} }">
        @csrf
        @method('PUT')

        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-primary-600 text-[12px] font-extrabold text-white">{{ initials($visit->patient?->name) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-extrabold text-ink">{{ $visit->patient?->name }}</p>
                        <p class="text-[10.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }} · {{ $visit->patient?->age }} tahun · {{ $visit->patient?->gender_label }}</p>
                    </div>
                    @if ($visit->patient?->allergies && strtolower($visit->patient->allergies) !== 'tidak ada')
                        <span class="badge bg-amber-50 text-amber-700"><x-icon name="alert" class="h-2.5 w-2.5" /> Alergi: {{ $visit->patient->allergies }}</span>
                    @endif
                </div>
            </div>

            <!-- SOAP -->
            <div class="card card-pad">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="clipboard" class="h-4 w-4" /></span>
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">SOAP · Catatan pemeriksaan</h2>
                        <p class="text-[10.5px] font-medium text-faint">Subjective, Objective, Assessment, Plan.</p>
                    </div>
                </div>

                <div class="mt-4 space-y-4">
                    <div>
                        <label for="subjective" class="label"><span class="mr-1.5 inline-grid h-5 w-5 place-items-center rounded bg-primary-50 text-[9px] font-extrabold text-primary-700">S</span> Keluhan & riwayat (subjective)</label>
                        <textarea id="subjective" name="subjective" rows="4" class="input" placeholder="Anamnesis: keluhan utama, onset, faktor pencetus, riwayat penyakit…">{{ old('subjective', $record->subjective ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="objective" class="label"><span class="mr-1.5 inline-grid h-5 w-5 place-items-center rounded bg-primary-50 text-[9px] font-extrabold text-primary-700">O</span> Pemeriksaan fisik (objective)</label>
                        <textarea id="objective" name="objective" rows="3" class="input" placeholder="Keadaan umum, tanda vital, pemeriksaan organ…">{{ old('objective', $record->objective ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="assessment" class="label"><span class="mr-1.5 inline-grid h-5 w-5 place-items-center rounded bg-primary-50 text-[9px] font-extrabold text-primary-700">A</span> Penilaian klinis (assessment)</label>
                        <textarea id="assessment" name="assessment" rows="3" class="input" placeholder="Diagnosis kerja dan pertimbangan klinis…">{{ old('assessment', $record->assessment ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="plan" class="label"><span class="mr-1.5 inline-grid h-5 w-5 place-items-center rounded bg-primary-50 text-[9px] font-extrabold text-primary-700">P</span> Rencana tindak lanjut (plan)</label>
                        <textarea id="plan" name="plan" rows="3" class="input" placeholder="Terapi, edukasi, pemeriksaan penunjang, jadwal kontrol…">{{ old('plan', $record->plan ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Diagnosis & catatan tambahan</h2>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="diagnosis" class="label">Diagnosis utama</label>
                        <input id="diagnosis" name="diagnosis" value="{{ old('diagnosis', $record->diagnosis ?? '') }}" class="input" placeholder="Contoh: Infeksi saluran napas atas">
                    </div>
                    <div>
                        <label for="icd10_code" class="label">Kode ICD-10 <span class="font-medium text-faint">(opsional)</span></label>
                        <input id="icd10_code" name="icd10_code" value="{{ old('icd10_code', $record->icd10_code ?? '') }}" class="input" placeholder="Contoh: J06.9">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="physical_exam" class="label">Pemeriksaan fisik lengkap</label>
                        <textarea id="physical_exam" name="physical_exam" rows="2" class="input">{{ old('physical_exam', $record->physical_exam ?? '') }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="disease_history" class="label">Riwayat penyakit</label>
                        <textarea id="disease_history" name="disease_history" rows="2" class="input">{{ old('disease_history', $record->disease_history ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="follow_up_date" class="label">Jadwal kontrol</label>
                        @php $minFollowUp = $record?->follow_up_date?->isPast() ? null : today()->toDateString(); @endphp
                        <input id="follow_up_date" name="follow_up_date" type="date" @if ($minFollowUp) min="{{ $minFollowUp }}" @endif value="{{ old('follow_up_date', $record?->follow_up_date?->format('Y-m-d')) }}" class="input">
                    </div>
                    <div>
                        <label for="status" class="label">Status rekam medis</label>
                        <select id="status" name="status" class="input" x-model="status">
                            @unless ($isFinal)
                                <option value="draft">Draft (dapat diubah)</option>
                            @endunless
                            <option value="final">Final (terkunci, revisi berjejak)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="notes" class="label">Catatan dokter</label>
                        <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $record->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="card card-pad" x-show="finalExists && status === 'final'" x-cloak>
                <label for="reason" class="label text-amber-700">Alasan koreksi / adendum <span class="text-danger">*</span></label>
                <textarea id="reason" name="reason" rows="2" class="input" :required="finalExists && status === 'final'"
                          placeholder="Jelaskan alasan perubahan, misalnya: koreksi diagnosis setelah hasil laboratorium keluar.">{{ old('reason') }}</textarea>
                @error('reason') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                <p class="hint">Alasan wajib diisi karena rekam medis sudah final. Snapshot lama disimpan permanen di riwayat revisi.</p>
            </div>

            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('medical-records.show', $visit) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Rekam Medis</button>
            </div>
        </div>

        <aside class="space-y-4">
            @if ($visit->latestVitalSign)
                <div class="card card-pad">
                    <div class="flex items-center justify-between">
                        <h3 class="text-[12.5px] font-extrabold text-ink">Tanda vital</h3>
                        <span class="badge bg-emerald-50 text-emerald-700">Tercatat</span>
                    </div>
                    <p class="text-[9.5px] font-medium text-faint">{{ $visit->latestVitalSign->recorded_at?->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                    <dl class="mt-3 grid grid-cols-2 gap-2.5 text-[11px]">
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">TD</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->blood_pressure }}</dd></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">Suhu</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->temperature }}°C</dd></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">Nadi</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->pulse }} bpm</dd></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">RR</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->respiration }} x/mnt</dd></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">BB / TB</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->weight }} / {{ $visit->latestVitalSign->height }}</dd></div>
                        <div class="rounded-lg bg-[#fafbfe] p-2.5"><dt class="text-[9px] font-bold uppercase text-faint">BMI</dt><dd class="mt-0.5 font-extrabold">{{ $visit->latestVitalSign->bmi }}</dd></div>
                    </dl>
                    @if ($visit->latestVitalSign->nursing_notes)
                        <p class="mt-3 text-[10px] font-medium leading-relaxed text-muted">{{ $visit->latestVitalSign->nursing_notes }}</p>
                    @endif
                </div>
            @else
                <div class="card card-pad">
                    <x-empty-state title="Tanda vital belum diisi" description="Minta perawat mencatat tanda vital sebelum konsultasi." icon="thermometer" />
                </div>
            @endif

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Komitmen integritas</h3>
                <ul class="mt-3 space-y-2.5 text-[10.5px] font-medium leading-relaxed text-muted">
                    <li class="flex gap-2"><x-icon name="shield" class="mt-0.5 h-3 w-3 shrink-0 text-primary-500" /> Rekam medis tidak dapat dihapus permanen.</li>
                    <li class="flex gap-2"><x-icon name="activity" class="mt-0.5 h-3 w-3 shrink-0 text-primary-500" /> Setiap perubahan final dicatat sebagai revisi.</li>
                    <li class="flex gap-2"><x-icon name="lock" class="mt-0.5 h-3 w-3 shrink-0 text-primary-500" /> Akses dibatasi sesuai peran pengguna.</li>
                </ul>
            </div>
        </aside>
    </form>
</x-app-layout>