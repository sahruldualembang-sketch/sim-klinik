<x-app-layout>
    <x-slot name="title">Pendaftaran Baru</x-slot>

    @php
        $doctorData = $doctors->map(function ($doctor) use ($doctorMeta) {
            return array_merge(
                ['id' => $doctor->id, 'name' => $doctor->user?->name ?? 'Dokter', 'polyclinic_id' => $doctor->polyclinic_id],
                $doctorMeta[$doctor->id] ?? []
            );
        })->values();

        $polyMap = $polyclinics->mapWithKeys(fn ($poly) => [$poly->id => $poly->name]);
    @endphp

    <x-page-header title="Pendaftaran Baru" subtitle="Daftarkan pasien lama atau pasien baru, lalu tentukan poli dan dokter.">
        <x-slot name="actions">
            <a href="{{ route('registrations.index') }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        </x-slot>
    </x-page-header>

    <form method="POST" action="{{ route('registrations.store') }}"
          x-data="{
              mode: @js((string) old('mode', 'existing')),
              polyclinic: @js((string) old('polyclinic_id', '')),
              doctor: @js((string) old('doctor_id', '')),
              doctors: @js($doctorData),
              polys: @js($polyMap),
              get filteredDoctors() { return this.doctors.filter(d => !this.polyclinic || String(d.polyclinic_id) === String(this.polyclinic)); },
              get currentDoctor() { return this.doctors.find(d => String(d.id) === String(this.doctor)); },
              get currentPoly() { return this.polys[this.polyclinic] ?? null; }
          }">
        @csrf
        <input type="hidden" name="mode" :value="mode">

        @if (! empty($archivedPatientNotice))
            <div class="mb-4 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3">
                <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-amber-500" />
                <div>
                    <p class="text-[11.5px] font-extrabold text-amber-800">Pasien tidak dapat didaftarkan</p>
                    <p class="text-[11px] font-medium text-amber-700">{{ $archivedPatientNotice }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            <div class="space-y-4 xl:col-span-2">
                <!-- Patient type -->
                <div class="card card-pad">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="user" class="h-4 w-4" /></span>
                        <div>
                            <h2 class="text-[13.5px] font-extrabold text-ink">1. Pilih pasien</h2>
                            <p class="text-[10.5px] font-medium text-faint">Gunakan data yang sudah ada atau buat baru.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="mode = 'existing'"
                                :class="mode === 'existing' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                                class="rounded-xl border-2 px-4 py-3 text-left transition">
                            <span class="flex items-center gap-2 text-[12px] font-extrabold"><x-icon name="users" class="h-4 w-4" /> Pasien lama</span>
                            <span class="mt-0.5 block text-[10px] font-medium opacity-70">Cari berdasarkan nama, No. RM, atau NIK.</span>
                        </button>
                        <button type="button" @click="mode = 'new'"
                                :class="mode === 'new' ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line bg-white text-muted'"
                                class="rounded-xl border-2 px-4 py-3 text-left transition">
                            <span class="flex items-center gap-2 text-[12px] font-extrabold"><x-icon name="user-plus" class="h-4 w-4" /> Pasien baru</span>
                            <span class="mt-0.5 block text-[10px] font-medium opacity-70">Nomor RM dibuat otomatis saat disimpan.</span>
                        </button>
                    </div>

                    <div class="mt-4" x-show="mode === 'existing'" x-cloak>
                        <div x-data="patientSearch(@js($selectedPatient))">
                            <label class="label">Cari pasien terdaftar</label>

                            <template x-if="!selected">
                                <div class="relative">
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-faint"><x-icon name="search" class="h-4 w-4" /></span>
                                        <input id="patient-search" type="search" x-model="query" @input.debounce.300ms="search()" @focus="open = results.length > 0"
                                               class="input pl-10" placeholder="Ketik minimal 2 karakter…" autocomplete="off">
                                        <span x-show="loading" class="absolute inset-y-0 right-3 flex items-center text-[10px] font-bold text-faint">Mencari…</span>
                                    </div>

                                    <div x-show="open && results.length > 0" x-cloak @click.outside="open = false"
                                         class="absolute z-30 mt-2 w-full overflow-hidden rounded-xl border border-line bg-white shadow-float">
                                        <template x-for="p in results" :key="p.id">
                                            <button type="button" @click="select(p)" :data-patient-result="p.id"
                                                    class="flex w-full items-center gap-3 border-b border-line px-3 py-2.5 text-left last:border-0 hover:bg-primary-50">
                                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-primary-100 text-[9px] font-extrabold text-primary-700" x-text="p.name.substring(0,2).toUpperCase()"></span>
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-[11.5px] font-bold text-ink" x-text="p.name"></span>
                                                    <span class="block text-[9.5px] font-semibold text-faint" x-text="p.no_rm + ' · ' + p.age + ' thn · ' + (p.phone || '-')"></span>
                                                </span>
                                                <x-icon name="chevron-right" class="h-3.5 w-3.5 text-faint" />
                                            </button>
                                        </template>
                                    </div>

                                    <p x-show="open && !loading && results.length === 0 && query.length >= 2" x-cloak class="mt-2 text-[11px] font-semibold text-amber-600">
                                        Pasien tidak ditemukan. Gunakan opsi “Pasien baru”.
                                    </p>
                                </div>
                            </template>

                            <template x-if="selected">
                                <div class="flex items-center gap-3 rounded-xl border border-primary-200 bg-primary-50 p-3">
                                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-primary-600 text-[11px] font-extrabold text-white" x-text="selected.name.substring(0,2).toUpperCase()"></span>
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[12px] font-extrabold text-ink" x-text="selected.name"></p>
                                        <p class="text-[10px] font-semibold text-primary-700" x-text="selected.no_rm + ' · ' + selected.age + ' tahun · ' + (selected.gender === 'L' ? 'Laki-laki' : 'Perempuan')"></p>
                                        <p class="mt-0.5 text-[9.5px] font-medium text-muted" x-text="'Alergi: ' + (selected.allergies || 'Tidak ada') + (selected.phone ? ' · ' + selected.phone : '')"></p>
                                    </div>
                                    <button type="button" @click="clear()" class="btn-secondary btn-sm">Ganti</button>
                                </div>
                            </template>

                            <input type="hidden" name="patient_id" :value="selected ? selected.id : ''">
                        </div>
                    </div>

                    <div class="mt-4" x-show="mode === 'new'" x-cloak>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="name" class="label">Nama lengkap <span class="text-danger">*</span></label>
                                <input id="name" name="name" value="{{ old('name') }}" class="input" :required="mode === 'new'" placeholder="Nama sesuai identitas">
                                @error('name') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="nik" class="label">NIK</label>
                                <input id="nik" name="nik" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" class="input" placeholder="16 digit">
                                @error('nik') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="birth_date" class="label">Tanggal lahir <span class="text-danger">*</span></label>
                                <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date') }}" max="{{ today()->subDay()->toDateString() }}" class="input" :required="mode === 'new'">
                                @error('birth_date') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="gender" class="label">Jenis kelamin <span class="text-danger">*</span></label>
                                <select id="gender" name="gender" class="input" :required="mode === 'new'">
                                    <option value="">Pilih</option>
                                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                                </select>
                                @error('gender') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="phone" class="label">Telepon</label>
                                <input id="phone" name="phone" value="{{ old('phone') }}" class="input" placeholder="08xx">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="address" class="label">Alamat</label>
                                <textarea id="address" name="address" rows="2" class="input">{{ old('address') }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="allergies" class="label">Alergi utama</label>
                                <input id="allergies" name="allergies" value="{{ old('allergies') }}" class="input" placeholder="Contoh: Penisilin / tidak ada">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Visit destination -->
                <div class="card card-pad">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="stethoscope" class="h-4 w-4" /></span>
                        <div>
                            <h2 class="text-[13.5px] font-extrabold text-ink">2. Tujuan kunjungan</h2>
                            <p class="text-[10.5px] font-medium text-faint">Pilih poli dan dokter sesuai jadwal praktik hari ini.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="polyclinic_id" class="label">Poli <span class="text-danger">*</span></label>
                            <select id="polyclinic_id" name="polyclinic_id" class="input" x-model="polyclinic" @change="doctor = ''" required>
                                <option value="">Pilih poli</option>
                                @foreach ($polyclinics as $poly)
                                    <option value="{{ $poly->id }}">{{ $poly->name }}</option>
                                @endforeach
                            </select>
                            @error('polyclinic_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="doctor_id" class="label">Dokter <span class="text-danger">*</span></label>
                            <select id="doctor_id" name="doctor_id" class="input" x-model="doctor" :disabled="!polyclinic" required>
                                <option value="">Pilih dokter</option>
                                <template x-for="d in filteredDoctors" :key="d.id">
                                    <option :value="String(d.id)"
                                            :disabled="!d.available || d.remaining === 0"
                                            x-text="d.name + (d.available ? ' · sisa ' + d.remaining + ' kuota' : ' · tidak praktik')"></option>
                                </template>
                            </select>
                            @error('doctor_id') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            <p class="hint" x-show="!polyclinic">Pilih poli terlebih dahulu.</p>
                        </div>

                        <div x-data="{ visitType: @js(old('visit_type', 'umum')) }">
                            <label for="visit_type" class="label">Jenis kunjungan <span class="text-danger">*</span></label>
                            <select id="visit_type" name="visit_type" x-model="visitType" class="input" required>
                                <option value="umum">Umum</option>
                                <option value="asuransi">BPJS / Asuransi</option>
                                <option value="kontrol">Kontrol</option>
                            </select>
                            <div x-show="visitType === 'asuransi'" x-cloak class="mt-2">
                                <label for="bpjs_number" class="label">No. BPJS (opsional)</label>
                                <input id="bpjs_number" name="bpjs_number" type="text" inputmode="numeric" maxlength="30" value="{{ old('bpjs_number') }}" class="input" placeholder="Nomor kartu BPJS">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="complaint" class="label">Keluhan awal</label>
                            <textarea id="complaint" name="complaint" rows="3" class="input" placeholder="Keluhan utama pasien saat mendaftar…">{{ old('complaint') }}</textarea>
                        </div>
                    </div>

                    <!-- Doctor schedule info -->
                    <template x-if="currentDoctor">
                        <div class="mt-3 rounded-xl border border-line bg-[#fafbfe] p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="grid h-8 w-8 place-items-center rounded-full bg-primary-100 text-[9px] font-extrabold text-primary-700" x-text="currentDoctor.name.substring(0,2).toUpperCase()"></span>
                                    <div>
                                        <p class="text-[11.5px] font-extrabold text-ink" x-text="currentDoctor.name"></p>
                                        <p class="text-[9.5px] font-semibold text-faint" x-text="currentDoctor.specialization || 'Dokter'"></p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <span class="badge bg-white text-muted" x-text="currentDoctor.available ? (currentDoctor.start_time?.substring(0,5) + ' – ' + currentDoctor.end_time?.substring(0,5)) : 'Tidak praktik hari ini'"></span>
                                    <span class="badge" :class="currentDoctor.remaining > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-600'"
                                          x-text="currentDoctor.available ? (currentDoctor.remaining + ' kuota tersisa') : 'Tidak tersedia'"></span>
                                </div>
                            </div>
                            <template x-if="currentDoctor.available && currentDoctor.remaining === 0">
                                <p class="mt-2 text-[10.5px] font-bold text-red-600">Kuota dokter pada sesi ini sudah penuh. Pilih dokter lain.</p>
                            </template>
                            <template x-if="currentDoctor.reason">
                                <p class="mt-2 text-[10.5px] font-semibold text-amber-600" x-text="'Catatan jadwal: ' + currentDoctor.reason"></p>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <a href="{{ route('registrations.index') }}" class="btn-secondary">Batal</a>
                    <button type="submit" class="btn-primary">
                        <x-icon name="check" class="h-4 w-4" /> Simpan & Buat Antrean
                    </button>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="card card-pad">
                    <h3 class="text-[13px] font-extrabold text-ink">Ringkasan pendaftaran</h3>
                    <dl class="mt-4 space-y-3 text-[11px]">
                        <div class="flex justify-between gap-3">
                            <dt class="font-semibold text-faint">Jenis pasien</dt>
                            <dd class="font-bold text-ink" x-text="mode === 'new' ? 'Pasien baru' : 'Pasien lama'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-semibold text-faint">Poli</dt>
                            <dd class="max-w-[160px] text-right font-bold text-ink" x-text="currentPoly || 'Belum dipilih'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-semibold text-faint">Dokter</dt>
                            <dd class="max-w-[160px] text-right font-bold text-ink" x-text="currentDoctor ? currentDoctor.name : 'Belum dipilih'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="font-semibold text-faint">Nomor antrean</dt>
                            <dd class="text-right font-bold text-primary-600">Otomatis</dd>
                        </div>
                    </dl>
                    <div class="mt-4 rounded-xl bg-primary-50 p-3">
                        <p class="text-[10.5px] font-semibold leading-relaxed text-primary-800">
                            Nomor antrean dibuat per poli. Kuota dokter divalidasi kembali di server saat penyimpanan untuk mencegah pendaftaran berlebih.
                        </p>
                    </div>
                </div>

                <div class="card card-pad">
                    <h3 class="text-[12.5px] font-extrabold text-ink">Alur setelah pendaftaran</h3>
                    <ol class="mt-3 space-y-3">
                        @foreach ([
                            ['1', 'Pasien menunggu', 'Nomor antrean tampil di layar ruang tunggu.'],
                            ['2', 'Pemeriksaan awal', 'Perawat mencatat tanda vital dan keluhan.'],
                            ['3', 'Konsultasi dokter', 'Dokter mengisi rekam medis dan resep.'],
                            ['4', 'Pembayaran', 'Kasir membuat tagihan dan kuitansi.'],
                        ] as [$step, $title, $desc])
                            <li class="flex gap-3">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-primary-50 text-[9px] font-extrabold text-primary-700">{{ $step }}</span>
                                <div>
                                    <p class="text-[11px] font-bold text-ink">{{ $title }}</p>
                                    <p class="text-[10px] font-medium leading-relaxed text-muted">{{ $desc }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </aside>
        </div>
    </form>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('patientSearch', (initial = null) => ({
                    query: initial ? initial.name : '',
                    results: [],
                    selected: initial,
                    open: false,
                    loading: false,
                    async search() {
                        if (this.query.trim().length < 2) {
                            this.results = [];
                            this.open = false;
                            return;
                        }
                        this.loading = true;
                        try {
                            const response = await fetch('{{ route('patients.search') }}?q=' + encodeURIComponent(this.query), {
                                headers: { 'Accept': 'application/json' }
                            });
                            this.results = await response.json();
                            this.open = true;
                        } catch (error) {
                            this.results = [];
                        } finally {
                            this.loading = false;
                        }
                    },
                    select(patient) {
                        this.selected = patient;
                        this.query = patient.name;
                        this.open = false;
                    },
                    clear() {
                        this.selected = null;
                        this.query = '';
                        this.results = [];
                        this.open = false;
                    }
                }));
            });
        </script>
    @endpush
</x-app-layout>