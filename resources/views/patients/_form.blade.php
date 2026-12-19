@php
    $isEdit = isset($patient);
    $action = $isEdit ? route('patients.update', $patient) : route('patients.store');
@endphp

<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <form method="POST" action="{{ $action }}" class="space-y-4 xl:col-span-2">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card card-pad">
            <div class="mb-4 flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="user" class="h-4 w-4" /></span>
                <div>
                    <h2 class="text-[13.5px] font-extrabold text-ink">Identitas pasien</h2>
                    <p class="text-[10.5px] font-medium text-faint">Data sesuai KTP / identitas resmi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="label">Nama lengkap <span class="text-danger">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $patient->name ?? '') }}" class="input" required autofocus>
                    @error('name') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="nik" class="label">NIK</label>
                    <input id="nik" name="nik" type="text" inputmode="numeric" maxlength="16" value="{{ old('nik', $patient->nik ?? '') }}" class="input" placeholder="16 digit NIK">
                    @error('nik') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="bpjs_number" class="label">No. BPJS (opsional)</label>
                    <input id="bpjs_number" name="bpjs_number" type="text" inputmode="numeric" maxlength="30" value="{{ old('bpjs_number', $patient->bpjs_number ?? '') }}" class="input" placeholder="Nomor kartu BPJS">
                    @error('bpjs_number') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="birth_date" class="label">Tanggal lahir <span class="text-danger">*</span></label>
                    <input id="birth_date" name="birth_date" type="date" value="{{ old('birth_date', isset($patient) ? $patient->birth_date?->format('Y-m-d') : '') }}" max="{{ today()->subDay()->toDateString() }}" class="input" required>
                    @error('birth_date') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="gender" class="label">Jenis kelamin <span class="text-danger">*</span></label>
                    <select id="gender" name="gender" class="input" required>
                        <option value="">Pilih jenis kelamin</option>
                        <option value="L" @selected(old('gender', $patient->gender ?? '') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender', $patient->gender ?? '') === 'P')>Perempuan</option>
                    </select>
                    @error('gender') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="blood_type" class="label">Golongan darah</label>
                    <select id="blood_type" name="blood_type" class="input">
                        <option value="">Tidak diketahui</option>
                        @foreach (['A', 'B', 'AB', 'O'] as $blood)
                            <option value="{{ $blood }}" @selected(old('blood_type', $patient->blood_type ?? '') === $blood)>{{ $blood }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <div class="mb-4 flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="phone" class="h-4 w-4" /></span>
                <div>
                    <h2 class="text-[13.5px] font-extrabold text-ink">Kontak & alamat</h2>
                    <p class="text-[10.5px] font-medium text-faint">Digunakan untuk pengingat dan komunikasi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="phone" class="label">Nomor telepon</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $patient->phone ?? '') }}" class="input" placeholder="08xx-xxxx-xxxx">
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $patient->email ?? '') }}" class="input" placeholder="nama@email.com">
                    @error('email') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="address" class="label">Alamat</label>
                    <textarea id="address" name="address" rows="2" class="input">{{ old('address', $patient->address ?? '') }}</textarea>
                </div>
                <div>
                    <label for="city" class="label">Kota / kabupaten</label>
                    <input id="city" name="city" type="text" value="{{ old('city', $patient->city ?? '') }}" class="input">
                </div>
                <div>
                    <label for="allergies" class="label">Alergi utama</label>
                    <input id="allergies" name="allergies" type="text" value="{{ old('allergies', $patient->allergies ?? '') }}" class="input" placeholder="Contoh: Penisilin / tidak ada">
                </div>
            </div>
        </div>

        <div class="card card-pad">
            <div class="mb-4 flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="users" class="h-4 w-4" /></span>
                <div>
                    <h2 class="text-[13.5px] font-extrabold text-ink">Penanggung jawab & catatan</h2>
                    <p class="text-[10.5px] font-medium text-faint">Opsional, untuk pasien anak atau kondisi khusus.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="responsible_name" class="label">Nama penanggung jawab</label>
                    <input id="responsible_name" name="responsible_name" type="text" value="{{ old('responsible_name', $patient->responsible_name ?? '') }}" class="input">
                </div>
                <div>
                    <label for="responsible_relation" class="label">Hubungan</label>
                    <input id="responsible_relation" name="responsible_relation" type="text" value="{{ old('responsible_relation', $patient->responsible_relation ?? '') }}" class="input" placeholder="Istri/Suami/Wali">
                </div>
                <div>
                    <label for="responsible_phone" class="label">Telepon penanggung jawab</label>
                    <input id="responsible_phone" name="responsible_phone" type="text" value="{{ old('responsible_phone', $patient->responsible_phone ?? '') }}" class="input">
                </div>
                <div class="sm:col-span-3">
                    <label for="notes" class="label">Catatan tambahan</label>
                    <textarea id="notes" name="notes" rows="2" class="input">{{ old('notes', $patient->notes ?? '') }}</textarea>
                </div>
                @if ($isEdit)
                    <div class="sm:col-span-3">
                        <label class="flex items-center gap-2 text-[12px] font-semibold text-ink">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-line text-primary-600 focus:ring-primary-200" @checked(old('is_active', $patient->is_active))>
                            Pasien aktif dan dapat didaftarkan kembali
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ $isEdit ? route('patients.show', $patient) : route('patients.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">
                <x-icon name="check" class="h-4 w-4" />
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pasien' }}
            </button>
        </div>
    </form>

    <aside class="space-y-4">
        <div class="card card-pad bg-gradient-to-br from-primary-600 to-primary-800 text-white">
            <x-icon name="shield" class="h-6 w-6 text-white/70" />
            <h3 class="mt-3 text-[14px] font-extrabold">Data pasien bersifat rahasia</h3>
            <p class="mt-1.5 text-[11px] font-medium leading-relaxed text-white/65">
                Setiap pembuatan dan perubahan data pasien tercatat pada audit trail lengkap dengan pengguna, waktu, dan alamat IP.
            </p>
        </div>

        <div class="card card-pad">
            <h3 class="text-[12.5px] font-extrabold text-ink">Panduan singkat</h3>
            <ul class="mt-3 space-y-2.5 text-[11px] font-medium leading-relaxed text-muted">
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" /> Nomor RM dibuat otomatis oleh sistem saat data disimpan.</li>
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" /> NIK bersifat unik; satu NIK hanya untuk satu pasien.</li>
                <li class="flex gap-2"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-emerald-500" /> Alergi utama akan ditampilkan pada halaman rekam medis.</li>
            </ul>
        </div>
    </aside>
</div>