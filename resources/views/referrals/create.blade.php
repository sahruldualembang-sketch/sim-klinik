<x-app-layout>
    <x-slot name="title">Buat Rujukan Pasien</x-slot>

    @php
        $selectedType = old('type', request('type', 'internal'));
        if (! in_array($selectedType, ['internal', 'eksternal'], true)) {
            $selectedType = 'internal';
        }
    @endphp

    <x-page-header title="Buat Rujukan Pasien" subtitle="Rujuk pasien ke poli lain di klinik (internal) atau ke rumah sakit / faskes lain (eksternal).">
        <x-slot name="actions">
            <a href="{{ route('referrals.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('referrals.store') }}" class="grid grid-cols-1 gap-4 xl:grid-cols-3"
          x-data="{
              type: @js($selectedType),
              targetPolyId: @js((string) old('target_polyclinic_id', '')),
              doctors: @js($doctors->map(fn ($d) => ['id' => $d->id, 'polyclinic_id' => $d->polyclinic_id, 'name' => $d->user?->name, 'specialization' => $d->specialization])->values()),
              filteredDoctors() {
                  if (!this.targetPolyId) return [];
                  return this.doctors.filter(d => String(d.polyclinic_id) === String(this.targetPolyId));
              }
          }">
        @csrf

        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Kunjungan asal</h2>
                <div class="mt-3">
                    <label for="visit_id" class="label">Pasien & kunjungan <span class="text-danger">*</span></label>
                    <select id="visit_id" name="visit_id" class="input" required>
                        <option value="">— Pilih kunjungan —</option>
                        @foreach ($visits as $v)
                            <option value="{{ $v->id }}" @selected((string) old('visit_id', $selectedVisit?->id) === (string) $v->id)>
                                {{ $v->patient?->name }} · {{ $v->patient?->no_rm }} · {{ $v->polyclinic?->name }} ({{ $v->queue_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('visit_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Jenis rujukan</h2>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <button type="button" @click="type = 'internal'"
                            :class="type === 'internal' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                            class="rounded-xl border-2 px-4 py-3 text-left transition">
                        <span class="block text-[12px] font-extrabold">Rujukan Internal (Antar Poli)</span>
                        <span class="mt-0.5 block text-[10px] font-medium opacity-75">Otomatis buat nomor antrean di poli tujuan klinik.</span>
                    </button>
                    <button type="button" @click="type = 'eksternal'"
                            :class="type === 'eksternal' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                            class="rounded-xl border-2 px-4 py-3 text-left transition">
                        <span class="block text-[12px] font-extrabold">Rujukan Eksternal (RS / Faskes Lain)</span>
                        <span class="mt-0.5 block text-[10px] font-medium opacity-75">Terbitkan surat rujukan PDF ke fasilitas lanjutan.</span>
                    </button>
                </div>
                <input type="hidden" name="type" :value="type">

                <div x-show="type === 'internal'" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="target_polyclinic_id" class="label">Poli tujuan <span class="text-danger">*</span></label>
                        <select id="target_polyclinic_id" name="target_polyclinic_id" x-model="targetPolyId" class="input" :required="type === 'internal'">
                            <option value="">— Pilih poli tujuan —</option>
                            @foreach ($polyclinics as $poly)
                                <option value="{{ $poly->id }}">{{ $poly->name }}</option>
                            @endforeach
                        </select>
                        @error('target_polyclinic_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="target_doctor_id" class="label">Dokter tujuan (opsional)</label>
                        <select id="target_doctor_id" name="target_doctor_id" class="input">
                            <option value="">Otomatis pilihkan dokter yang praktik</option>
                            <template x-for="doc in filteredDoctors()" :key="doc.id">
                                <option :value="String(doc.id)" x-text="doc.name + (doc.specialization ? ' — ' + doc.specialization : '')"></option>
                            </template>
                        </select>
                        @error('target_doctor_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div x-show="type === 'eksternal'" x-cloak class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="external_facility" class="label">RS / Faskes tujuan <span class="text-danger">*</span></label>
                        <input id="external_facility" name="external_facility" value="{{ old('external_facility') }}" class="input" :required="type === 'eksternal'" placeholder="Contoh: RSUD Dr. Soetomo">
                        @error('external_facility') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="external_department" class="label">Poli / Spesialis tujuan (opsional)</label>
                        <input id="external_department" name="external_department" value="{{ old('external_department') }}" class="input" placeholder="Contoh: Poli Jantung / Poli Mata">
                    </div>
                </div>

                <div class="mt-4">
                    <label for="reason" class="label">Alasan / keterangan rujukan <span class="text-danger">*</span></label>
                    <textarea id="reason" name="reason" rows="3" class="input" required placeholder="Contoh: Pasien membutuhkan pemeriksaan spesialis mata lanjutan terkait keluhan penglihatan kabur.">{{ old('reason') }}</textarea>
                    @error('reason') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="mt-4">
                    <label for="clinical_summary" class="label">Ringkasan klinis / tindakan yang sudah diberikan (opsional)</label>
                    <textarea id="clinical_summary" name="clinical_summary" rows="3" class="input" placeholder="Tanda vital, diagnosis sementara, atau obat yang sudah diberikan…">{{ old('clinical_summary') }}</textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('referrals.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Rujukan</button>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Alur rujukan dunia nyata</h3>
                <ul class="mt-3 space-y-2 text-[10.5px] font-medium leading-relaxed text-muted">
                    <li><strong class="text-ink">Internal:</strong> pasien diperiksa di poli awal terlebih dahulu, lalu dokter merujuk ke poli lain di klinik. Nomor antrean poli tujuan langsung terbuat otomatis.</li>
                    <li><strong class="text-ink">Eksternal:</strong> pasien membutuhkan penanganan lanjutan di rumah sakit lain. Surat rujukan PDF dapat langsung dicetak.</li>
                </ul>
            </div>
        </aside>
    </form>
</x-app-layout>
