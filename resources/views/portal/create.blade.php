<x-guest-layout>
    <div>
        <h1 class="text-[22px] font-extrabold tracking-[-0.03em] text-ink">Reservasi Online</h1>
        <p class="mt-1 text-[12px] font-medium leading-relaxed text-muted">
            Daftar kunjungan dari rumah tanpa antre di loket. Reservasi dapat dibuat untuk hari ini sampai 14 hari ke depan.
            Silakan datang dan check-in di loket pada tanggal kunjungan.
        </p>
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
                @foreach ($polyclinics as $poly)
                    <option value="{{ $poly->id }}" @selected((string) old('polyclinic_id') === (string) $poly->id)>{{ $poly->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="doctor_id" class="label">Dokter</label>
            <select id="doctor_id" name="doctor_id" class="input" required>
                <option value="">— Pilih poli terlebih dahulu —</option>
                @foreach ($doctors as $doctor)
                    <option value="{{ $doctor->id }}" data-polyclinic-id="{{ $doctor->polyclinic_id }}" @selected((string) old('doctor_id') === (string) $doctor->id)>{{ $doctor->user?->name }} — {{ $doctor->specialization }}</option>
                @endforeach
            </select>
            <p id="schedule-info" class="mt-1.5 text-[10.5px] font-medium text-muted"></p>
        </div>

        <div>
            <label for="visit_date" class="label">Tanggal kunjungan</label>
            <input id="visit_date" type="date" name="visit_date" class="input"
                   min="{{ today()->toDateString() }}" max="{{ today()->addDays(14)->toDateString() }}"
                   value="{{ old('visit_date', today()->toDateString()) }}" required>
        </div>

        <div>
            <label for="name" class="label">Nama lengkap pasien</label>
            <input id="name" type="text" name="name" class="input" value="{{ old('name') }}" maxlength="120" required>
            <p class="mt-1 text-[10px] font-medium text-faint">Bila nomor HP sudah terdaftar, data pasien lama akan dipakai.</p>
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
                <label for="gender" class="label">Jenis kelamin</label>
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
            <label for="complaint" class="label">Keluhan (opsional)</label>
            <textarea id="complaint" name="complaint" class="input" rows="2" maxlength="1000">{{ old('complaint') }}</textarea>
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
                allOptions.forEach(function (opt) {
                    if (opt.dataset.polyclinicId === polyId) doctorSelect.appendChild(opt);
                });
                if (!doctorSelect.querySelector('option[value="' + doctorSelect.value + '"]')) doctorSelect.value = '';
                checkSchedule();
            }

            function checkSchedule() {
                var doctorId = doctorSelect.value;
                var date = dateInput.value;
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

            polySelect.addEventListener('change', filterDoctors);
            doctorSelect.addEventListener('change', checkSchedule);
            dateInput.addEventListener('change', checkSchedule);
            filterDoctors();
        })();
    </script>
</x-guest-layout>
