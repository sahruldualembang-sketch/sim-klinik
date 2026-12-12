<x-app-layout>
    <x-slot name="title">Pemeriksaan Awal</x-slot>

    <x-page-header :title="'Pemeriksaan Awal · '.$visit->patient?->name" :subtitle="'Antrean '.$visit->queue_code.' · '.$visit->polyclinic?->name.' · '.$visit->doctor?->user?->name">
        <x-slot name="actions">
            @can('queues.view')
                <a href="{{ route('queues.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Antrean</a>
            @endcan
            @can('medical-records.view')
                <a href="{{ route('medical-records.show', $visit) }}" class="btn-soft">Lihat Rekam Medis</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <form method="POST" action="{{ route('vitals.store', $visit) }}" class="space-y-4 xl:col-span-2"
              x-data="{ sys: @js((string) old('systolic', $vital->systolic ?? '')), dia: @js((string) old('diastolic', $vital->diastolic ?? '')), w: @js((string) old('weight', $vital->weight ?? '')), h: @js((string) old('height', $vital->height ?? '')),
                        get bmi() { if (!this.w || !this.h || this.h <= 0) return '—'; return (this.w / Math.pow(this.h / 100, 2)).toFixed(1); } }">
            @csrf

            @if ($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[11.5px] font-semibold text-red-700">
                    Periksa kembali data yang diisi. {{ $errors->first() }}
                </div>
            @endif

            <div class="card card-pad">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-full bg-primary-600 text-[12px] font-extrabold text-white">{{ initials($visit->patient?->name) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-extrabold text-ink">{{ $visit->patient?->name }}</p>
                        <p class="text-[10.5px] font-semibold text-faint">{{ $visit->patient?->no_rm }} · {{ $visit->patient?->age }} tahun · {{ $visit->patient?->gender_label }}</p>
                    </div>
                    <x-badge :status="$visit->status" />
                </div>
                @if ($visit->patient?->allergies && strtolower($visit->patient->allergies) !== 'tidak ada')
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[10.5px] font-semibold text-amber-700">
                        Alergi: {{ $visit->patient->allergies }}
                    </div>
                @endif
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Tanda vital</h2>
                <p class="text-[10.5px] font-medium text-faint">Isi hasil pengukuran terbaru. Kolom boleh dikosongkan bila tidak diukur.</p>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div>
                        <label class="label">TD sistolik</label>
                        <div class="relative">
                            <input type="number" name="systolic" x-model="sys" min="50" max="260" class="input pr-10" placeholder="120">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">mmHg</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">TD diastolik</label>
                        <div class="relative">
                            <input type="number" name="diastolic" x-model="dia" min="30" max="180" class="input pr-10" placeholder="80">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">mmHg</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">Suhu</label>
                        <div class="relative">
                            <input type="number" name="temperature" step="0.1" value="{{ old('temperature', $vital->temperature ?? '') }}" min="30" max="45" class="input pr-8" placeholder="36.5">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">°C</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">Nadi</label>
                        <div class="relative">
                            <input type="number" name="pulse" value="{{ old('pulse', $vital->pulse ?? '') }}" min="30" max="220" class="input pr-10" placeholder="80">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">bpm</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">Respirasi</label>
                        <div class="relative">
                            <input type="number" name="respiration" value="{{ old('respiration', $vital->respiration ?? '') }}" min="5" max="60" class="input pr-10" placeholder="18">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">x/mnt</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">Berat badan</label>
                        <div class="relative">
                            <input type="number" name="weight" x-model="w" step="0.1" min="1" max="400" class="input pr-8" placeholder="60">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">kg</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">Tinggi badan</label>
                        <div class="relative">
                            <input type="number" name="height" x-model="h" step="0.1" min="30" max="250" class="input pr-8" placeholder="165">
                            <span class="absolute inset-y-0 right-3 flex items-center text-[9px] font-bold text-faint">cm</span>
                        </div>
                    </div>
                    <div>
                        <label class="label">BMI</label>
                        <div class="flex h-[42px] items-center justify-between rounded-xl border border-line bg-[#fafbfe] px-3.5">
                            <span class="text-[13px] font-extrabold text-ink" x-text="bmi"></span>
                            <span class="text-[9px] font-bold text-faint">otomatis</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-3">
                    <div>
                        <label for="chief_complaint" class="label">Keluhan utama <span class="text-danger">*</span></label>
                        <textarea id="chief_complaint" name="chief_complaint" rows="3" class="input" required>{{ old('chief_complaint', $vital->chief_complaint ?? $visit->complaint) }}</textarea>
                        @error('chief_complaint') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nursing_notes" class="label">Catatan keperawatan</label>
                        <textarea id="nursing_notes" name="nursing_notes" rows="3" class="input" placeholder="Kondisi umum pasien, tindakan awal, observasi…">{{ old('nursing_notes', $vital->nursing_notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                @can('queues.view')
                    <a href="{{ route('queues.index') }}" class="btn-secondary">Batal</a>
                @endcan
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Tanda Vital</button>
            </div>
        </form>

        <aside class="space-y-4">
            @if ($vital)
                <div class="card card-pad">
                    <h3 class="text-[12.5px] font-extrabold text-ink">Pemeriksaan sebelumnya</h3>
                    <p class="mt-0.5 text-[10px] font-medium text-faint">{{ $vital->recorded_at?->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                    <dl class="mt-3 space-y-2.5 text-[11px]">
                        @foreach ([
                            ['Tekanan darah', $vital->blood_pressure.' mmHg'],
                            ['Suhu', ($vital->temperature ?? '—').' °C'],
                            ['Nadi', ($vital->pulse ?? '—').' bpm'],
                            ['Respirasi', ($vital->respiration ?? '—').' x/mnt'],
                            ['Berat / tinggi', ($vital->weight ?? '—').' kg / '.($vital->height ?? '—').' cm'],
                            ['BMI', $vital->bmi ?? '—'],
                        ] as [$label, $value])
                            <div class="flex justify-between gap-2">
                                <dt class="font-semibold text-faint">{{ $label }}</dt>
                                <dd class="font-bold text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif

            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Panduan pengukuran</h3>
                <ul class="mt-3 space-y-2.5 text-[10.5px] font-medium leading-relaxed text-muted">
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Pasien duduk tenang minimal 5 menit sebelum pengukuran tekanan darah.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Gunakan manset sesuai lingkar lengan pasien.</li>
                    <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3 w-3 shrink-0 text-emerald-500" /> Catat keluhan dengan kata-kata pasien sendiri bila memungkinkan.</li>
                </ul>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="lock" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11.5px] font-bold">Data klinis terlindungi</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Setiap akses dan perubahan tanda vital tercatat pada audit trail dengan identitas perawat.</p>
            </div>
        </aside>
    </div>
</x-app-layout>