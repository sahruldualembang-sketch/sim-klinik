<x-app-layout>
    <x-slot name="title">Buat Resep</x-slot>

    @php
        $initialItems = old('items', [['medicine_name' => '', 'dosage' => '', 'usage_rule' => '', 'quantity' => 1, 'unit' => 'tablet', 'notes' => '']]);
        if (count($initialItems) === 0) {
            $initialItems = [['medicine_name' => '', 'dosage' => '', 'usage_rule' => '', 'quantity' => 1, 'unit' => 'tablet', 'notes' => '']];
        }
    @endphp

    <x-page-header title="Buat Resep" subtitle="Tuliskan obat, dosis, dan aturan pakai untuk pasien.">
        <x-slot name="actions">
            <a href="{{ route('prescriptions.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('prescriptions.store') }}" class="grid grid-cols-1 gap-4 xl:grid-cols-3"
          x-data='{
              items: @json($initialItems),
              templates: {
                  umum: [
                      { medicine_name: "Paracetamol 500 mg", dosage: "3 x 1 tablet", usage_rule: "Bila demam atau nyeri", quantity: 10, unit: "tablet", notes: "" },
                      { medicine_name: "Ambroxol 30 mg", dosage: "3 x 1 tablet", usage_rule: "Sesudah makan", quantity: 10, unit: "tablet", notes: "" }
                  ],
                  gigi: [
                      { medicine_name: "Asam Mefenamat 500 mg", dosage: "3 x 1 tablet", usage_rule: "Sesudah makan", quantity: 6, unit: "tablet", notes: "" },
                      { medicine_name: "Amoxicillin 500 mg", dosage: "3 x 1 kapsul", usage_rule: "Habiskan sesuai aturan", quantity: 15, unit: "kapsul", notes: "" }
                  ],
                  anak: [
                      { medicine_name: "Paracetamol Sirup 120 mg/5 ml", dosage: "3 x 1 sendok teh", usage_rule: "Bila demam", quantity: 1, unit: "botol", notes: "" },
                      { medicine_name: "Zinc 20 mg", dosage: "1 x 1 tablet", usage_rule: "Malam hari", quantity: 10, unit: "tablet", notes: "" }
                  ]
              },
              addItem() { this.items.push({ medicine_name: "", dosage: "", usage_rule: "", quantity: 1, unit: "tablet", notes: "" }); },
              removeItem(index) { if (this.items.length > 1) this.items.splice(index, 1); },
              applyTemplate(key) { this.items = JSON.parse(JSON.stringify(this.templates[key])); }
          }'>
        @csrf

        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <h2 class="text-[13.5px] font-extrabold text-ink">Kunjungan & pasien</h2>
                <div class="mt-3">
                    <label for="visit_id" class="label">Pilih kunjungan <span class="text-danger">*</span></label>
                    <select id="visit_id" name="visit_id" class="input" required>
                        <option value="">Pilih kunjungan pasien</option>
                        @foreach ($visits as $visit)
                            <option value="{{ $visit->id }}" @selected((string) old('visit_id', $selectedVisit?->id) === (string) $visit->id)>
                                {{ $visit->patient?->name }} · {{ $visit->patient?->no_rm }} · {{ $visit->polyclinic?->name }} · {{ $visit->visit_date?->format('d/m/Y') }}
                            </option>
                        @endforeach
                    </select>
                    @error('visit_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>

                @if ($selectedVisit)
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-primary-200 bg-primary-50 p-3">
                        <span class="grid h-9 w-9 place-items-center rounded-full bg-primary-600 text-[10px] font-extrabold text-white">{{ initials($selectedVisit->patient?->name) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[11.5px] font-extrabold text-ink">{{ $selectedVisit->patient?->name }}</p>
                            <p class="text-[10px] font-semibold text-primary-700">{{ $selectedVisit->patient?->no_rm }} · {{ $selectedVisit->patient?->age }} tahun</p>
                            <p class="text-[9.5px] font-medium text-muted">Alergi: {{ $selectedVisit->patient?->allergies ?: 'Tidak ada' }}</p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="card card-pad">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">Daftar obat</h2>
                        <p class="text-[10.5px] font-medium text-faint">Minimal satu obat. Maksimal 20 item per resep.</p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="applyTemplate('umum')">Template umum</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="applyTemplate('gigi')">Gigi</button>
                        <button type="button" class="chip hover:border-primary-200 hover:text-primary-600" @click="applyTemplate('anak')">Anak</button>
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="rounded-xl border border-line bg-[#fafbfe] p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-primary-600">Obat <span x-text="index + 1"></span></span>
                                <button type="button" class="text-faint transition hover:text-red-500" @click="removeItem(index)" :disabled="items.length === 1" title="Hapus item">
                                    <x-icon name="trash" class="h-3.5 w-3.5" />
                                </button>
                            </div>
                            <div class="mt-2 grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                                <div class="sm:col-span-6">
                                    <label class="label">Nama obat <span class="text-danger">*</span></label>
                                    <input type="text" x-model="item.medicine_name" :name="'items['+index+'][medicine_name]'" class="input" required placeholder="Nama obat & kekuatan">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="label">Dosis</label>
                                    <input type="text" x-model="item.dosage" :name="'items['+index+'][dosage]'" class="input" placeholder="3 x 1 tablet">
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="label">Jumlah <span class="text-danger">*</span></label>
                                    <div class="flex gap-1.5">
                                        <input type="number" x-model.number="item.quantity" :name="'items['+index+'][quantity]'" min="1" max="999" class="input" required>
                                        <input type="text" x-model="item.unit" :name="'items['+index+'][unit]'" class="input w-20" placeholder="tablet">
                                    </div>
                                </div>
                                <div class="sm:col-span-7">
                                    <label class="label">Aturan pakai</label>
                                    <input type="text" x-model="item.usage_rule" :name="'items['+index+'][usage_rule]'" class="input" placeholder="Sesudah makan / bila demam">
                                </div>
                                <div class="sm:col-span-5">
                                    <label class="label">Catatan item</label>
                                    <input type="text" x-model="item.notes" :name="'items['+index+'][notes]'" class="input" placeholder="Opsional">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <button type="button" class="btn-secondary mt-3 w-full" @click="addItem()">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Obat
                </button>

                <div class="mt-4">
                    <label for="notes" class="label">Catatan resep</label>
                    <textarea id="notes" name="notes" rows="2" class="input" placeholder="Contoh: diminum setelah makan, habiskan sesuai aturan.">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                <a href="{{ route('prescriptions.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan & Cetak Resep</button>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Alur resep</h3>
                <ol class="mt-3 space-y-3">
                    @foreach ([
                        ['Dokter', 'Resep dibuat saat konsultasi.'],
                        ['Dicetak', 'Resep dicetak untuk dibawa pasien.'],
                        ['Diberikan', 'Resep diberikan ke pasien untuk ditebus di apotek luar.'],
                    ] as [$title, $desc])
                        <li class="flex gap-2.5">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary-500"></span>
                            <div>
                                <p class="text-[10.5px] font-bold text-ink">{{ $title }}</p>
                                <p class="text-[9.5px] font-medium leading-relaxed text-muted">{{ $desc }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="shield" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Resep & obat terkontrol</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">
                    Resep tidak dapat dihapus. Koreksi dilakukan dengan membuat resep baru dan mencatat alasannya pada rekam medis.
                </p>
            </div>
        </aside>
    </form>
</x-app-layout>