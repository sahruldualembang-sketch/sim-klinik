<x-guest-layout>
    <div>
        <h1 class="text-[22px] font-extrabold tracking-[-0.03em] text-ink">Reservasi Online</h1>
        <p class="mt-1 text-[12px] font-medium leading-relaxed text-muted">
            Daftar kunjungan dari rumah tanpa antre di loket. Reservasi dapat dibuat untuk hari ini sampai 14 hari ke depan.
            Silakan datang dan check-in di loket pada tanggal kunjungan.
        </p>
    </div>

    @if (session('portal_reservation'))
        @php $activeRes = session('portal_reservation'); @endphp
        <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-700">Reservasi Aktif Anda</p>
                    <p class="mt-0.5 text-[14px] font-extrabold text-ink">
                        Nomor Antrean {{ $activeRes['queue_code'] ?? '-' }}
                        <span class="font-semibold text-muted">· {{ $activeRes['polyclinic'] ?? '' }}</span>
                    </p>
                    <p class="text-[10.5px] font-medium text-muted">{{ $activeRes['patient_name'] ?? '' }} · {{ $activeRes['visit_date'] ?? '' }}</p>
                </div>
                <a href="{{ route('portal.confirmation') }}" class="btn-primary btn-sm">
                    Lihat Antrean Saya
                </a>
            </div>
        </div>
    @endif

    <div class="mt-4 rounded-2xl border border-line bg-[#f8f9fd] p-3.5" x-data="{ open: @js((bool) ($errors->has('lookup_query') || $errors->has('lookup_birth_date') || session('lookup_open'))) }">
        <div class="flex items-center justify-between gap-2">
            <p class="text-[11px] font-bold text-ink">Sudah daftar sebelumnya / ganti HP?</p>
            <button type="button" @click="open = !open" class="btn-secondary btn-sm">
                <span x-text="open ? 'Tutup' : 'Cek Antrean Saya'"></span>
            </button>
        </div>
        <form x-show="open" x-cloak method="POST" action="{{ route('portal.lookup') }}" class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
            @csrf
            <div>
                <label for="lookup_query" class="label">No. HP / No. Kunjungan</label>
                <input id="lookup_query" type="text" name="lookup_query" value="{{ old('lookup_query') }}" class="input" placeholder="08xxxx / KUN-..." required>
            </div>
            <div>
                <label for="lookup_birth_date" class="label">Tanggal Lahir</label>
                <input id="lookup_birth_date" type="date" name="lookup_birth_date" value="{{ old('lookup_birth_date') }}" max="{{ today()->subDay()->toDateString() }}" class="input" required>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn-primary w-full justify-center">Cari Antrean</button>
            </div>
        </form>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[11.5px] font-medium text-red-700">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('portal.store') }}" class="mt-5 space-y-3.5" id="reservation-form">
        @csrf

        <div>
            <label for="polyclinic_id" class="label">Poli</label>
            <select id="polyclinic_id" name="polyclinic_id" class="input" required>
                <option value="">— Pilih poli —</option>
                <option value="belum_tahu" @selected(in_array(old('polyclinic_id'), ['belum_tahu', 'tidak_tahu'], true))>Belum Tahu (Pilihkan Poli)</option>
                @foreach ($polyclinics as $poly)
                    <option value="{{ $poly->id }}" @selected((string) old('polyclinic_id') === (string) $poly->id)>{{ $poly->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="doctor_id" class="label">Dokter</label>
            <select id="doctor_id" name="doctor_id" class="input" required>
                <option value="">— Pilih poli terlebih dahulu —</option>
                <option value="belum_tahu" @selected(in_array(old('doctor_id'), ['belum_tahu', 'tidak_tahu'], true))>Belum Tahu (Pilihkan Dokter)</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}" data-polyclinic-id="{{ $doctor->polyclinic_id }}" @selected((string) old('doctor_id') === (string) $doctor->id)>{{ $doctor->user?->name }} — {{ $doctor->specialization }}</option>
                @endforeach
            </select>
            <p id="schedule-info" class="mt-1.5 text-[10.5px] font-medium text-muted"></p>
        </div>

        <div>
            <label class="label">Apakah Anda terdaftar BPJS?</label>
            <div class="grid grid-cols-2 gap-2.5">
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-3.5 py-2.5 text-[12px] font-semibold text-ink transition hover:border-primary-300">
                    <input type="radio" name="is_bpjs" value="0" class="text-primary-600 focus:ring-primary-500" @checked(old('is_bpjs', '0') === '0')>
                    <span>Tidak / Umum</span>
                </label>
                <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line bg-white px-3.5 py-2.5 text-[12px] font-semibold text-ink transition hover:border-primary-300">
                    <input type="radio" name="is_bpjs" value="1" class="text-primary-600 focus:ring-primary-500" @checked(old('is_bpjs') === '1')>
                    <span>Ya, Terdaftar BPJS</span>
                </label>
            </div>
        </div>

        <div id="bpjs-number-wrap" class="{{ old('is_bpjs') === '1' ? '' : 'hidden' }}">
            <label for="bpjs_number" class="label">Nomor BPJS <span class="text-danger">*</span></label>
            <input id="bpjs_number" type="text" name="bpjs_number" class="input"
                   value="{{ old('bpjs_number') }}" inputmode="numeric" maxlength="30"
                   placeholder="Masukkan nomor kartu BPJS">
        </div>

        <div>
            <label for="visit_date" class="label">Tanggal kunjungan</label>
            <input id="visit_date" type="date" name="visit_date" class="input"
                   min="{{ today()->toDateString() }}" max="{{ today()->addDays(14)->toDateString() }}"
                   value="{{ old('visit_date', today()->toDateString()) }}" required>
        </div>

        <div>
            <label for="name" class="label">Nama lengkap pasien <span class="text-danger">*</span></label>
            <input id="name" type="text" name="name" class="input" value="{{ old('name') }}" maxlength="120" required>
            <p class="mt-1 text-[10px] font-medium text-faint">Wajib diisi. Bila nomor HP sudah terdaftar, data pasien lama akan dipakai.</p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="nik" class="label">NIK (opsional)</label>
                <input id="nik" type="text" name="nik" class="input" value="{{ old('nik') }}" inputmode="numeric" maxlength="16" placeholder="16 digit">
            </div>
            <div>
                <label for="birth_date" class="label">Tanggal lahir</label>
                <input id="birth_date" type="date" name="birth_date" class="input" value="{{ old('birth_date') }}" max="{{ today()->subDay()->toDateString() }}" required>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="gender" class="label">Jenis kelamin <span class="text-danger">*</span></label>
                <select id="gender" name="gender" class="input" required>
                    <option value="">— Pilih —</option>
                    <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                    <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                </select>
            </div>
            <div>
                <label for="phone" class="label">No. HP</label>
                <input id="phone" type="tel" name="phone" class="input" value="{{ old('phone') }}" maxlength="30" placeholder="08xxxxxxxxxx">
            </div>
        </div>

        <div>
            <label for="address" class="label">Alamat</label>
            <textarea id="address" name="address" class="input" rows="2" maxlength="500">{{ old('address') }}</textarea>
        </div>

        <div>
            <label for="allergies" class="label">Alergi (opsional)</label>
            <input id="allergies" type="text" name="allergies" class="input" value="{{ old('allergies') }}" maxlength="500" placeholder="Contoh: Penisilin">
        </div>

        <div>
            <label for="complaint" class="label">Keluhan <span class="text-danger">*</span></label>
            <textarea id="complaint" name="complaint" class="input" rows="2" maxlength="1000" required placeholder="Contoh: Demam dan batuk sejak 2 hari lalu">{{ old('complaint') }}</textarea>
        </div>

        <button type="submit" class="btn-primary w-full justify-center">Buat Reservasi</button>
        <p class="text-center text-[10.5px] font-medium text-faint">Sudah di klinik? Pendaftaran juga dilayani langsung di loket.</p>
    </form>

    <script>
        (function () {
            var polySelect = document.getElementById('polyclinic_id');
            var doctorSelect = document.getElementById('doctor_id');
            var dateInput = document.getElementById('visit_date');
            var info = document.getElementById('schedule-info');
            var allOptions = Array.from(doctorSelect.querySelectorAll('option[data-polyclinic-id]'));

            function filterDoctors() {
                var polyId = polySelect.value;
                doctorSelect.querySelectorAll('option[data-polyclinic-id]').forEach(function (opt) { opt.remove(); });
                if (!polyId) {
                    doctorSelect.value = '';
                    info.textContent = '';
                    return;
                }
                if (polyId === 'belum_tahu' || polyId === 'tidak_tahu') {
                    doctorSelect.value = 'belum_tahu';
                    info.textContent = 'Poli dan dokter akan diarahkan oleh petugas saat check-in.';
                    return;
                }
                allOptions.forEach(function (opt) {
                    if (opt.dataset.polyclinicId === polyId) doctorSelect.appendChild(opt);
                });
                if (!doctorSelect.querySelector('option[value="' + doctorSelect.value + '"]')) doctorSelect.value = '';
                checkSchedule();
            }

            function checkSchedule() {
                var polyId = polySelect.value;
                var doctorId = doctorSelect.value;
                var date = dateInput.value;
                if (polyId === 'belum_tahu' || polyId === 'tidak_tahu') {
                    info.textContent = 'Poli dan dokter akan diarahkan oleh petugas saat check-in.';
                    return;
                }
                if (doctorId === 'belum_tahu' || doctorId === 'tidak_tahu') {
                    info.textContent = 'Dokter akan dipilihkan oleh klinik sesuai jadwal praktik.';
                    return;
                }
                if (!doctorId || !date) { info.textContent = ''; return; }
                info.textContent = 'Memeriksa jadwal dokter…';
                fetch('{{ route('portal.schedule') }}?doctor_id=' + encodeURIComponent(doctorId) + '&date=' + encodeURIComponent(date))
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.available) {
                            info.textContent = 'Dokter tidak praktik pada tanggal tersebut.' + (data.reason ? ' (' + data.reason + ')' : '');
                        } else if (data.remaining === 0) {
                            info.textContent = 'Kuota dokter pada tanggal tersebut sudah penuh.';
                        } else {
                            var start = data.start_time ? data.start_time.slice(0, 5) : '-';
                            var end = data.end_time ? data.end_time.slice(0, 5) : '-';
                            info.textContent = 'Praktik ' + start + '–' + end + ' · sisa kuota ' + data.remaining + ' dari ' + data.quota + '.';
                        }
                    })
                    .catch(function () { info.textContent = ''; });
            }

            var bpjsWrap = document.getElementById('bpjs-number-wrap');
            var bpjsInput = document.getElementById('bpjs_number');
            var bpjsRadios = document.querySelectorAll('input[name="is_bpjs"]');

            function syncBpjsField() {
                var selected = document.querySelector('input[name="is_bpjs"]:checked');
                var isBpjs = selected && selected.value === '1';
                bpjsWrap.classList.toggle('hidden', !isBpjs);
                bpjsInput.required = isBpjs;
                if (!isBpjs) bpjsInput.value = '';
            }

            bpjsRadios.forEach(function (radio) {
                radio.addEventListener('change', syncBpjsField);
            });
            syncBpjsField();

            polySelect.addEventListener('change', filterDoctors);
            doctorSelect.addEventListener('change', checkSchedule);
            dateInput.addEventListener('change', checkSchedule);
            filterDoctors();
        })();
    </script>
</x-guest-layout>
