<x-app-layout>
    <x-slot name="title">Permintaan Penunjang</x-slot>

    @php
        $rawType = old('type', request('type', 'lab'));
        $selectedType = in_array($rawType, ['lab', 'radiologi'], true) ? $rawType : 'lab';
    @endphp

    <x-page-header title="Permintaan Penunjang" subtitle="Buat permintaan laboratorium atau radiologi untuk pasien.">
        <x-slot name="actions">
            <a href="{{ route('supporting.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('supporting.store') }}" class="grid grid-cols-1 gap-4 xl:grid-cols-3"
          x-data="{
              type: @js($selectedType),
              visitId: @js((string) old('visit_id', $selectedVisit?->id ?? '')),
              biodata: @js($visitBiodata),
              currentPatient() {
                  return this.visitId && this.biodata[this.visitId] ? this.biodata[this.visitId] : null;
              }
          }">
        @csrf

        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Biodata & kunjungan pasien</h2>
                <div class="mt-3">
                    <label for="visit_id" class="label">Kunjungan pasien <span class="text-danger">*</span></label>
                    <select id="visit_id" name="visit_id" x-model="visitId" class="input" required>
                        <option value="">Pilih kunjungan</option>
                        @foreach ($visits as $visit)
                            <option value="{{ $visit->id }}" @selected((string) old('visit_id', $selectedVisit?->id) === (string) $visit->id)>
                                {{ $visit->patient?->name }} · {{ $visit->patient?->no_rm }} · {{ $visit->polyclinic?->name }} · {{ $visit->visit_date?->format('d/m/Y') }}
                            </option>
                        @endforeach
                    </select>
                    @error('visit_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>

                <template x-if="currentPatient()">
                    <div class="mt-3 rounded-xl border border-primary-200 bg-primary-50/70 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-[12.5px] font-extrabold text-ink" x-text="currentPatient().name"></p>
                                <p class="text-[10px] font-bold text-primary-700">
                                    <span x-text="currentPatient().no_rm"></span> ·
                                    <span x-text="currentPatient().age + ' thn'"></span> ·
                                    <span x-text="currentPatient().gender"></span>
                                </p>
                            </div>
                            <span class="badge bg-white text-primary-700" x-text="'Lahir: ' + currentPatient().birth_date"></span>
                        </div>
                        <div class="mt-2.5 grid grid-cols-1 gap-2 border-t border-primary-200/70 pt-2.5 text-[10.5px] sm:grid-cols-3">
                            <div><span class="font-semibold text-muted">No. HP:</span> <span class="font-bold text-ink" x-text="currentPatient().phone"></span></div>
                            <div><span class="font-semibold text-muted">Alergi:</span> <span class="font-bold text-ink" x-text="currentPatient().allergies"></span></div>
                            <div><span class="font-semibold text-muted">Alamat:</span> <span class="font-bold text-ink" x-text="currentPatient().address"></span></div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Jenis pemeriksaan</h2>

                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="type = 'lab'"
                            :class="type === 'lab' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                            class="rounded-xl border-2 px-4 py-3 text-left transition">
                        <span class="flex items-center gap-2 text-[12px] font-extrabold"><x-icon name="flask" class="h-4 w-4" /> Laboratorium</span>
                        <span class="mt-0.5 block text-[10px] font-medium opacity-70">Darah, urin, kimia klinik.</span>
                    </button>
                    <button type="button" @click="type = 'radiologi'"
                            :class="type === 'radiologi' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                            class="rounded-xl border-2 px-4 py-3 text-left transition">
                        <span class="flex items-center gap-2 text-[12px] font-extrabold"><x-icon name="scan" class="h-4 w-4" /> Radiologi</span>
                        <span class="mt-0.5 block text-[10px] font-medium opacity-70">Rontgen, USG, CT scan.</span>
                    </button>
                </div>
                <input type="hidden" name="type" :value="type">

                <div class="mt-4">
                    <label for="examination_name" class="label">Nama pemeriksaan <span class="text-danger">*</span></label>
                    <input id="examination_name" name="examination_name" value="{{ old('examination_name') }}" class="input" required placeholder="Contoh: Pemeriksaan Darah Lengkap / Rontgen Thorax PA">
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="document.getElementById('examination_name').value = 'Pemeriksaan Darah Lengkap'">Darah lengkap</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="document.getElementById('examination_name').value = 'Profil Lipid'">Profil lipid</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="document.getElementById('examination_name').value = 'Gula Darah Sewaktu'">Gula darah</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="document.getElementById('examination_name').value = 'Rontgen Thorax PA'">Rontgen thorax</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="document.getElementById('examination_name').value = 'USG Abdomen'">USG abdomen</button>
                    </div>
                    @error('examination_name') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4">
                    <label for="symptoms" class="label">Gejala / keluhan pasien masuk unit</label>
                    <textarea id="symptoms" name="symptoms" rows="2" class="input" placeholder="Contoh: Demam tinggi 3 hari, nyeri dada, sesak napas…">{{ old('symptoms', $selectedVisit?->complaint) }}</textarea>
                </div>

                <div class="mt-4">
                    <label for="entry_reason" class="label">Alasan masuk Laboratorium / Radiologi</label>
                    <textarea id="entry_reason" name="entry_reason" rows="2" class="input" placeholder="Contoh: Skrining infeksi, evaluasi paru-paru, kontrol gula darah…">{{ old('entry_reason') }}</textarea>
                </div>

                <div class="mt-4">
                    <label for="clinical_notes" class="label">Catatan klinis tambahan</label>
                    <textarea id="clinical_notes" name="clinical_notes" rows="2" class="input" placeholder="Indikasi pemeriksaan, diagnosis kerja, atau pertanyaan klinis…">{{ old('clinical_notes') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('supporting.index') }}" class="btn-secondary">Batal</a>
                <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Kirim Permintaan</button>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Status permintaan</h3>
                <div class="mt-3 space-y-2.5">
                    @foreach (['menunggu' => 'Dikirim ke unit penunjang', 'diproses' => 'Sedang dikerjakan', 'selesai' => 'Hasil tersedia', 'terverifikasi' => 'Hasil diverifikasi dokter'] as $status => $desc)
                        <div class="flex gap-2">
                            <span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-primary-400"></span>
                            <div>
                                <p class="text-[10px] font-bold capitalize text-ink">{{ $status }}</p>
                                <p class="text-[9.5px] font-medium text-muted">{{ $desc }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="plug" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Siap integrasi</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Permintaan dapat dikirim ke laboratorium/radiologi eksternal melalui lapisan integrasi ketika modul diaktifkan.</p>
            </div>
        </aside>
    </form>
</x-app-layout>