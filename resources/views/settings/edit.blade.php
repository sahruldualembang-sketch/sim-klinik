<x-app-layout>
    <x-slot name="title">Pengaturan Klinik</x-slot>

    <x-page-header title="Pengaturan Klinik" subtitle="Profil, penomoran dokumen, master poli, dan tarif layanan.">
        <x-slot name="actions">
            <span class="chip"><x-icon name="building" class="h-3 w-3" /> {{ $polyclinics->count() }} poli · {{ $services->count() }} layanan · {{ $doctors->count() }} dokter</span>
        </x-slot>
    </x-page-header>

    @php
        $rawTab = (string) request('tab', 'profil');
        $activeTab = in_array($rawTab, ['profil', 'poli', 'layanan', 'dokter'], true) ? $rawTab : 'profil';
    @endphp
    <div class="card p-1.5" x-data="{ tab: @js($activeTab), editPoly: null, editService: null, editDoctor: null }">
        <div class="flex flex-wrap gap-1 rounded-xl bg-[#f4f5fa] p-1">
            @foreach (['profil' => 'Profil Klinik', 'poli' => 'Poli', 'layanan' => 'Layanan & Tarif', 'dokter' => 'Dokter'] as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'bg-white text-primary-700 shadow-sm' : 'text-muted hover:text-primary-600'"
                        class="rounded-lg px-4 py-2 text-[11.5px] font-bold transition">{{ $label }}</button>
            @endforeach
        </div>

        <!-- Profile -->
        <div x-show="tab === 'profil'" class="p-4 sm:p-5">
            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                @csrf
                @method('PUT')

                <div class="space-y-4 xl:col-span-2">
                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Identitas klinik</h2>
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="label">Nama klinik <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name', $settings->name) }}" class="input" required>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Tagline</label>
                                <input type="text" name="tagline" value="{{ old('tagline', $settings->tagline) }}" class="input">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label">Alamat</label>
                                <textarea name="address" rows="2" class="input">{{ old('address', $settings->address) }}</textarea>
                            </div>
                            <div><label class="label">Telepon</label><input type="text" name="phone" value="{{ old('phone', $settings->phone) }}" class="input"></div>
                            <div><label class="label">Email</label><input type="email" name="email" value="{{ old('email', $settings->email) }}" class="input"></div>
                            <div><label class="label">Website</label><input type="text" name="website" value="{{ old('website', $settings->website) }}" class="input"></div>
                            <div><label class="label">No. SIP / Izin</label><input type="text" name="sip_number" value="{{ old('sip_number', $settings->sip_number) }}" class="input"></div>
                        </div>
                    </div>

                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Format penomoran</h2>
                        <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div><label class="label">No. RM</label><input type="text" name="rm_prefix" value="{{ old('rm_prefix', $settings->rm_prefix) }}" class="input" required></div>
                            <div><label class="label">Invoice</label><input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings->invoice_prefix) }}" class="input" required></div>
                            <div><label class="label">Resep</label><input type="text" name="prescription_prefix" value="{{ old('prescription_prefix', $settings->prescription_prefix) }}" class="input" required></div>
                        </div>
                        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label class="label">Zona waktu</label>
                                <select name="timezone" class="input">
                                    @foreach (['Asia/Jakarta' => 'WIB · Asia/Jakarta', 'Asia/Makassar' => 'WITA · Asia/Makassar', 'Asia/Jayapura' => 'WIT · Asia/Jayapura'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('timezone', $settings->timezone) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="label" for="logo">Logo klinik</label>
                                <label for="logo" class="input flex cursor-pointer items-center justify-between gap-2 py-2">
                                    <span id="logo-name" class="truncate text-[10.5px] font-medium text-muted">{{ $settings->logo_path ? basename($settings->logo_path) : 'Pilih file logo…' }}</span>
                                    <span class="btn-secondary btn-sm pointer-events-none">Pilih</span>
                                    <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="sr-only" onchange="document.getElementById('logo-name').textContent = this.files[0]?.name || 'Pilih file logo…'">
                                </label>
                                <p class="mt-1 text-[9.5px] font-medium text-faint">PNG/JPG/WebP, maks. 1 MB.</p>
                                @error('logo') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Teks pengumuman antrean (suara)</h2>
                        <p class="mt-1 text-[10.5px] font-medium text-muted">
                            Kalimat yang dibacakan saat nomor antrean dipanggil. Gunakan placeholder
                            <code class="rounded bg-[#f4f5fa] px-1 py-0.5 font-bold">{nomor}</code>,
                            <code class="rounded bg-[#f4f5fa] px-1 py-0.5 font-bold">{poli}</code>, dan
                            <code class="rounded bg-[#f4f5fa] px-1 py-0.5 font-bold">{dokter}</code> —
                            akan diganti otomatis dengan data antrean.
                        </p>
                        <div class="mt-4 space-y-3">
                            <div>
                                <label class="label">Kalimat saat nomor dipanggil</label>
                                <textarea name="announce_template" rows="2" class="input" maxlength="300"
                                    placeholder="Nomor antrean {nomor}, silakan menuju {poli}.">{{ old('announce_template', $settings->announce_template ?: 'Nomor antrean {nomor}, silakan menuju {poli}.') }}</textarea>
                                <p class="mt-1 text-[9.5px] font-medium text-faint">
                                    Contoh hasil: <span class="font-semibold">Nomor antrean B-003, silakan menuju Poli Gigi.</span>
                                    Jika poli/dokter kosong, bagian itu otomatis dibersihkan.
                                </p>
                            </div>
                            <div>
                                <label class="label">Kalimat tombol "Uji Suara"</label>
                                <input type="text" name="announce_test_text" class="input" maxlength="300"
                                    value="{{ old('announce_test_text', $settings->announce_test_text ?: 'Uji suara pengumuman antrean. Nomor antrean B 0 0 3, silakan menuju Poli Gigi.') }}">
                            </div>
                            <label class="flex items-center gap-2 text-[11px] font-semibold text-ink">
                                <input type="checkbox" name="announce_doctor" value="1" class="h-4 w-4 rounded border-slate-300"
                                    @checked(old('announce_doctor', $settings->announce_doctor))>
                                Sebutkan nama dokter dalam pengumuman
                            </label>
                        </div>
                    </div>

                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Suara pengumuman</h2>
                        <p class="mt-1 text-[10.5px] font-medium text-muted">
                            Suara pengumuman dibacakan otomatis oleh browser pada layar antrean maupun perangkat petugas
                            (dan juga lewat speaker server lokal bila mesin suara terpasang).
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-2 rounded-xl border border-line bg-[#f8f9fd] px-4 py-3">
                            <span class="flex items-center gap-2 text-[11.5px] font-bold {{ ($settings->announce_sound_enabled ?? true) ? 'text-emerald-700' : 'text-slate-500' }}">
                                <span class="h-2 w-2 rounded-full {{ ($settings->announce_sound_enabled ?? true) ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ ($settings->announce_sound_enabled ?? true) ? 'Suara aktif' : 'Suara nonaktif' }}
                            </span>
                            <span class="text-[10px] font-medium text-faint">
                                {{ ($settings->announce_sound_enabled ?? true)
                                    ? 'Setiap nomor yang dipanggil akan diumumkan.'
                                    : 'Nomor tetap tampil di layar, tanpa suara.' }}
                            </span>
                            @if ($outputDevice)
                                <span class="ml-auto text-[10px] font-semibold text-muted">
                                    Perangkat: <span class="font-bold text-ink">{{ $outputDevice }}</span>
                                </span>
                            @endif
                        </div>

                        @if (! ($announceReadiness['ready'] ?? true))
                            <div class="mt-3 rounded-xl border border-slate-200 bg-[#f8f9fd] px-4 py-3">
                                <p class="text-[11px] font-bold text-ink">
                                    Mode suara browser aktif (hosting / VPS)
                                </p>
                                <p class="mt-1 text-[10px] font-medium leading-relaxed text-muted">
                                    Mesin suara lokal server tidak terpasang, sehingga suara diputar langsung melalui browser perangkat yang membuka SIM-Klinik.
                                    Pastikan izin suara (Sound) pada browser diizinkan untuk situs ini.
                                </p>
                            </div>
                        @endif

                        @can('settings.manage')
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button type="submit" form="announce-toggle-form" class="btn-secondary btn-sm">
                                    <x-icon name="{{ ($settings->announce_sound_enabled ?? true) ? 'x' : 'bell' }}" class="h-3.5 w-3.5" />
                                    {{ ($settings->announce_sound_enabled ?? true) ? 'Matikan Suara' : 'Nyalakan Suara' }}
                                </button>
                                <button type="submit" form="announce-test-form" class="btn-secondary btn-sm">
                                    <x-icon name="bell" class="h-3.5 w-3.5" /> Uji Suara
                                </button>
                                <span class="text-[10px] font-medium text-faint">
                                    Uji suara langsung berbunyi saat tombol ditekan{{ ($settings->announce_sound_enabled ?? true) ? '.' : ', walau suara sedang nonaktif.' }}
                                </span>
                            </div>
                        @endcan

                        @if ($settings->announce_test_sent_at)
                            <p class="mt-2 text-[9.5px] font-medium text-faint">
                                Uji suara terakhir: {{ $settings->announce_test_sent_at->diffForHumans() }}.
                            </p>
                        @endif
                    </div>

                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Jam operasional</h2>
                        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($days as $day)
                                <div>
                                    <label class="label capitalize">{{ $day }}</label>
                                    <input type="text" name="operational_hours[{{ $day }}]" value="{{ old('operational_hours.'.$day, $settings->operational_hours[$day] ?? '') }}" class="input" placeholder="08:00 - 21:00">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @can('settings.manage')
                        <div class="flex justify-end">
                            <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Pengaturan</button>
                        </div>
                    @endcan
                </div>

                <aside class="space-y-4">
                    <div class="card card-pad text-center">
                        @if ($settings->logo_path)
                            <img src="{{ asset('storage/'.$settings->logo_path) }}" alt="Logo klinik" class="mx-auto h-20 w-20 rounded-2xl object-cover">
                        @else
                            <span class="mx-auto grid h-20 w-20 place-items-center rounded-2xl bg-primary-600 text-white shadow-primary">
                                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.4-7.5-10A4.5 4.5 0 0 1 12 7.7 4.5 4.5 0 0 1 19.5 11c0 5.6-7.5 10-7.5 10Z"/><path d="M12 10.5v4M10 12.5h4"/></svg>
                            </span>
                        @endif
                        <p class="mt-3 text-[13px] font-extrabold text-ink">{{ $settings->name }}</p>
                        <p class="text-[10px] font-medium text-faint">{{ $settings->tagline }}</p>
                        <p class="mt-3 text-[10px] font-medium text-muted">{{ $settings->phone }}<br>{{ $settings->email }}</p>
                    </div>

                    <div class="card card-pad bg-navy text-white">
                        <x-icon name="info" class="h-5 w-5 text-white/50" />
                        <p class="mt-2 text-[11px] font-bold">Perubahan berdampak luas</p>
                        <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Perubahan format penomoran hanya berlaku untuk dokumen baru. Dokumen lama tetap menggunakan nomor yang sudah terbit.</p>
                    </div>

                    <div class="card card-pad" x-data="{ copied: false }">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-[12.5px] font-extrabold text-ink">QR Pendaftaran Online</h3>
                            <span class="badge bg-primary-50 text-primary-700">Untuk Pasien</span>
                        </div>
                        <p class="mt-1 text-[10px] font-medium leading-relaxed text-muted">
                            Cetak QR ini untuk ditempel di meja pendaftaran atau ruang tunggu agar pasien bisa scan dan mendaftar langsung dari HP.
                        </p>

                        <div class="mt-3 flex justify-center rounded-xl border border-line bg-white p-3">
                            <div class="[&>svg]:h-40 [&>svg]:w-40">{!! $portalQrSvg !!}</div>
                        </div>

                        <div class="mt-3 rounded-lg bg-[#f8f9fd] px-3 py-2 text-[10px] font-medium text-muted break-all">
                            {{ $portalUrl }}
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('settings.portal-qr.pdf') }}" target="_blank" class="btn-primary btn-sm flex-1 justify-center">
                                <x-icon name="printer" class="h-3.5 w-3.5" /> Print / PDF QR
                            </a>
                            <button type="button"
                                    @click="navigator.clipboard?.writeText(@js($portalUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="btn-secondary btn-sm">
                                <span x-text="copied ? 'Tersalin!' : 'Salin Link'"></span>
                            </button>
                            <a href="{{ $portalUrl }}" target="_blank" class="btn-ghost btn-sm">
                                Buka Halaman
                            </a>
                        </div>
                    </div>
                </aside>
            </form>
        </div>

        <!-- Polyclinics -->
        <div x-show="tab === 'poli'" x-cloak class="p-4 sm:p-5">
            <div class="mb-4 grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card card-pad xl:col-span-2">
                    <h2 class="text-[13.5px] font-extrabold text-ink">Master poli</h2>
                    <p class="text-[10.5px] font-medium text-faint">Poli aktif akan muncul pada formulir pendaftaran.</p>
                    <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        @foreach ($polyclinics as $poly)
                            <div class="rounded-xl border border-line p-3.5 transition hover:border-primary-200">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <span class="grid h-9 w-9 place-items-center rounded-lg text-[10px] font-extrabold text-white" style="background: {{ $poly->color }}">{{ $poly->code }}</span>
                                        <div>
                                            <p class="text-[11.5px] font-extrabold text-ink">{{ $poly->name }}</p>
                                            <p class="text-[9.5px] font-medium text-faint">{{ $poly->doctors_count }} dokter · {{ $poly->visits_count }} kunjungan</p>
                                        </div>
                                    </div>
                                    @if ($poly->is_active)<x-badge status="aktif" label="Aktif" />@else<x-badge status="nonaktif" label="Nonaktif" />@endif
                                </div>
                                <p class="mt-2 text-[10px] font-medium leading-relaxed text-muted">{{ $poly->description ?: 'Tanpa deskripsi.' }}</p>
                                <div class="mt-2 flex justify-end gap-1">
                                    @can('settings.manage')
                                        <button type="button" class="btn-secondary btn-sm"
                                                @click="editPoly = @js(['id' => $poly->id, 'code' => $poly->code, 'name' => $poly->name, 'description' => $poly->description, 'color' => $poly->color, 'sort_order' => $poly->sort_order, 'is_active' => $poly->is_active])">
                                            <x-icon name="edit" class="h-3 w-3" /> Edit
                                        </button>
                                        <form method="POST" action="{{ route('settings.polyclinics.destroy', $poly) }}" onsubmit="return confirm('Hapus poli ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn-ghost btn-sm text-red-500"><x-icon name="trash" class="h-3 w-3" /></button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @can('settings.manage')
                    <div class="card card-pad">
                        <h2 class="text-[13px] font-extrabold text-ink">Tambah poli</h2>
                        <form method="POST" action="{{ route('settings.polyclinics.store') }}" class="mt-3 space-y-2.5">
                            @csrf
                            <div><label class="label">Kode</label><input name="code" class="input" placeholder="UMU" required maxlength="10"></div>
                            <div><label class="label">Nama poli</label><input name="name" class="input" placeholder="Poli Umum" required></div>
                            <div><label class="label">Deskripsi</label><textarea name="description" rows="2" class="input"></textarea></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><label class="label">Warna</label><input type="color" name="color" value="#4f46e5" class="input h-[42px] py-1"></div>
                                <div><label class="label">Urutan</label><input type="number" name="sort_order" value="0" min="0" max="99" class="input"></div>
                            </div>
                            <button class="btn-primary w-full">Tambah Poli</button>
                        </form>
                    </div>
                @endcan
            </div>

            <!-- Poly edit modal -->
            <template x-if="editPoly"><div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="editPoly = null"></div>
                <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                    <div class="flex items-start justify-between">
                        <h3 class="text-[15px] font-extrabold text-ink">Edit poli</h3>
                        <button type="button" @click="editPoly = null" class="text-faint hover:text-ink"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <form method="POST" :action="'{{ url('/pengaturan/poli') }}/' + editPoly?.id" class="mt-4 space-y-2.5">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Kode</label><input name="code" x-model="editPoly.code" class="input" required></div>
                            <div><label class="label">Nama</label><input name="name" x-model="editPoly.name" class="input" required></div>
                        </div>
                        <div><label class="label">Deskripsi</label><textarea name="description" rows="2" x-model="editPoly.description" class="input"></textarea></div>
                        <div class="grid grid-cols-3 gap-2">
                            <div><label class="label">Warna</label><input type="color" name="color" x-model="editPoly.color" class="input h-[42px] py-1"></div>
                            <div><label class="label">Urutan</label><input type="number" name="sort_order" x-model="editPoly.sort_order" class="input"></div>
                            <div class="flex items-end"><label class="flex items-center gap-2 text-[11px] font-semibold"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" x-model="editPoly.is_active" class="rounded border-line text-primary-600"> Aktif</label></div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="btn-secondary" @click="editPoly = null">Batal</button>
                            <button class="btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div></template>
        </div>

        <!-- Services -->
        <div x-show="tab === 'layanan'" x-cloak class="p-4 sm:p-5">
            <div class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 px-5 pb-3 pt-5">
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">Layanan & tarif</h2>
                        <p class="text-[10.5px] font-medium text-faint">Tarif dipakai pada tindakan dan tagihan.</p>
                    </div>
                    @can('settings.manage')
                        <button type="button" class="btn-primary" @click="editService = { id: null, code: '', name: '', category: 'tindakan', price: 0, unit: 'kali', description: '', is_active: true }">
                            <x-icon name="plus" class="h-4 w-4" /> Tambah Layanan
                        </button>
                    @endcan
                </div>

                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Layanan</th><th>Kategori</th><th class="text-right">Tarif</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($services as $service)
                                <tr>
                                    <td class="text-[10.5px] font-bold">{{ $service->code }}</td>
                                    <td>
                                        <p class="text-[11px] font-bold">{{ $service->name }}</p>
                                        <p class="text-[9.5px] font-medium text-faint">{{ $service->description ?: '—' }}</p>
                                    </td>
                                    <td class="text-[10.5px] capitalize">{{ $service->category }}</td>
                                    <td class="text-right text-[11px] font-extrabold">{{ rupiah($service->price) }}</td>
                                    <td>@if ($service->is_active)<x-badge status="aktif" label="Aktif" />@else<x-badge status="nonaktif" label="Nonaktif" />@endif</td>
                                    <td class="text-right">
                                        <div class="flex justify-end gap-1">
                                            @can('settings.manage')
                                                <button type="button" class="btn-secondary btn-sm"
                                                        @click="editService = @js(['id' => $service->id, 'code' => $service->code, 'name' => $service->name, 'category' => $service->category, 'price' => (float) $service->price, 'unit' => $service->unit, 'description' => $service->description, 'is_active' => $service->is_active])">
                                                    <x-icon name="edit" class="h-3 w-3" /> Edit
                                                </button>
                                                <form method="POST" action="{{ route('settings.services.destroy', $service) }}" onsubmit="return confirm('Hapus layanan ini?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn-ghost btn-sm text-red-500"><x-icon name="trash" class="h-3 w-3" /></button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Service modal -->
            <template x-if="editService"><div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="editService = null"></div>
                <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                    <div class="flex items-start justify-between">
                        <h3 class="text-[15px] font-extrabold text-ink" x-text="editService?.id ? 'Edit layanan' : 'Tambah layanan'"></h3>
                        <button type="button" @click="editService = null" class="text-faint hover:text-ink"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <form method="POST" :action="editService?.id ? '{{ url('/pengaturan/layanan') }}/' + editService.id : '{{ route('settings.services.store') }}'" class="mt-4 space-y-2.5">
                        @csrf
                        <template x-if="editService?.id"><input type="hidden" name="_method" value="PUT"></template>
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Kode</label><input name="code" x-model="editService.code" class="input" required></div>
                            <div><label class="label">Kategori</label>
                                <select name="category" x-model="editService.category" class="input">
                                    @foreach (['konsultasi', 'tindakan', 'lab', 'radiologi', 'lainnya'] as $category)
                                        <option value="{{ $category }}">{{ ucfirst($category) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div><label class="label">Nama layanan</label><input name="name" x-model="editService.name" class="input" required></div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">Tarif (Rp)</label><input type="number" name="price" x-model.number="editService.price" min="0" step="1000" class="input" required></div>
                            <div><label class="label">Satuan</label><input name="unit" x-model="editService.unit" class="input"></div>
                        </div>
                        <div><label class="label">Deskripsi</label><textarea name="description" rows="2" x-model="editService.description" class="input"></textarea></div>
                        <label class="flex items-center gap-2 text-[11px] font-semibold">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editService.is_active" class="rounded border-line text-primary-600"> Layanan aktif
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="btn-secondary" @click="editService = null">Batal</button>
                            <button class="btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div></template>
        </div>

        <!-- Doctors -->
        <div x-show="tab === 'dokter'" x-cloak class="p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <div class="card overflow-hidden xl:col-span-2">
                    <div class="px-5 pb-3 pt-5">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Profil dokter</h2>
                        <p class="text-[10.5px] font-medium text-faint">Profil ini menghubungkan akun pengguna dengan poli, SIP/STR, dan jadwal praktik.</p>
                    </div>
                    @if ($doctors->isEmpty())
                        <x-empty-state title="Belum ada profil dokter" description="Buat akun dengan peran Dokter, lalu lengkapi profilnya di sini." icon="stethoscope" />
                    @else
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Dokter</th><th>Poli</th><th>SIP / STR</th><th class="text-center">Jadwal</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                                <tbody>
                                    @foreach ($doctors as $doctor)
                                        <tr>
                                            <td>
                                                <div class="flex items-center gap-2.5">
                                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-50 text-[10px] font-extrabold text-primary-700">{{ initials($doctor->user?->name ?? 'DR') }}</span>
                                                    <div>
                                                        <p class="text-[11.5px] font-bold">{{ $doctor->user?->name ?? 'Dokter' }}</p>
                                                        <p class="text-[10px] font-medium text-faint">{{ $doctor->specialization ?: 'Dokter umum' }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-[10.5px] font-semibold">{{ $doctor->polyclinic?->name ?? '—' }}</td>
                                            <td>
                                                <p class="text-[10px] font-semibold">{{ $doctor->sip_number ?: 'SIP —' }}</p>
                                                <p class="text-[9.5px] font-medium text-faint">{{ $doctor->str_number ?: 'STR —' }}</p>
                                            </td>
                                            <td class="text-center"><span class="badge bg-[#f4f5fa] text-muted">{{ $doctor->schedules_count }}</span></td>
                                            <td>@if ($doctor->is_active)<x-badge status="aktif" label="Aktif" />@else<x-badge status="nonaktif" label="Nonaktif" />@endif</td>
                                            <td class="text-right">
                                                <div class="flex justify-end gap-1">
                                                    @can('settings.manage')
                                                        <button type="button" class="btn-secondary btn-sm"
                                                                @click="editDoctor = @js(['id' => $doctor->id, 'name' => $doctor->user?->name, 'polyclinic_id' => $doctor->polyclinic_id, 'specialization' => $doctor->specialization, 'sip_number' => $doctor->sip_number, 'str_number' => $doctor->str_number, 'is_active' => $doctor->is_active])">
                                                            <x-icon name="edit" class="h-3 w-3" /> Edit
                                                        </button>
                                                        <form method="POST" action="{{ route('settings.doctors.destroy', $doctor) }}" onsubmit="return confirm('Hapus profil dokter ini? Riwayat kunjungan tetap tersimpan.')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn-ghost btn-sm text-red-500" title="Hapus profil dokter"><x-icon name="trash" class="h-3 w-3" /></button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="card card-pad">
                    <h2 class="text-[13px] font-extrabold text-ink">Tambah profil dokter</h2>
                    <p class="mt-0.5 text-[10px] font-medium text-faint">Pilih akun berperan Dokter yang belum memiliki profil.</p>
                    @if ($doctorUsers->isEmpty())
                        <div class="mt-3 rounded-xl border border-dashed border-line bg-[#fafbfe] p-3 text-[10.5px] font-medium text-muted">
                            Semua akun dokter sudah memiliki profil. Buat akun baru dengan peran Dokter terlebih dahulu.
                        </div>
                        @can('users.manage')
                            <a href="{{ route('users.create') }}" class="btn-secondary mt-3 w-full">Buat Akun Dokter</a>
                        @endcan
                    @else
                        @can('settings.manage')
                            <form method="POST" action="{{ route('settings.doctors.store') }}" class="mt-3 space-y-2.5">
                            @csrf
                            <div>
                                <label class="label">Akun dokter</label>
                                <select name="user_id" class="input" required>
                                    <option value="">Pilih akun dokter</option>
                                    @foreach ($doctorUsers as $doctorUser)
                                        <option value="{{ $doctorUser->id }}" @selected(old('user_id') == $doctorUser->id)>{{ $doctorUser->name }} · {{ $doctorUser->email }}</option>
                                    @endforeach
                                </select>
                                @error('user_id') <p class="mt-1 text-[10.5px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="label">Poli utama</label>
                                <select name="polyclinic_id" class="input">
                                    <option value="">Belum ditentukan</option>
                                    @foreach ($polyclinics as $poly)
                                        <option value="{{ $poly->id }}" @selected(old('polyclinic_id') == $poly->id)>{{ $poly->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="label">Spesialisasi</label><input name="specialization" value="{{ old('specialization') }}" class="input" placeholder="Dokter umum / Sp. A"></div>
                            <div class="grid grid-cols-2 gap-2">
                                <div><label class="label">No. SIP</label><input name="sip_number" value="{{ old('sip_number') }}" class="input" maxlength="50"></div>
                                <div><label class="label">No. STR</label><input name="str_number" value="{{ old('str_number') }}" class="input" maxlength="50"></div>
                            </div>
                            <label class="flex items-center gap-2 text-[11px] font-semibold">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" checked class="rounded border-line text-primary-600"> Dokter aktif
                            </label>
                            <button class="btn-primary w-full">Tambah Profil Dokter</button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>

            <!-- Doctor edit modal -->
            <template x-if="editDoctor"><div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div class="absolute inset-0 bg-navy/40 backdrop-blur-sm" @click="editDoctor = null"></div>
                <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-float" x-transition>
                    <div class="flex items-start justify-between">
                        <div>
                            <h3 class="text-[15px] font-extrabold text-ink">Edit profil dokter</h3>
                            <p class="text-[10.5px] font-medium text-faint" x-text="editDoctor?.name"></p>
                        </div>
                        <button type="button" @click="editDoctor = null" class="text-faint hover:text-ink"><x-icon name="x" class="h-4 w-4" /></button>
                    </div>
                    <form method="POST" :action="'{{ url('/pengaturan/dokter') }}/' + editDoctor?.id" class="mt-4 space-y-2.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="label">Poli utama</label>
                            <select name="polyclinic_id" x-model="editDoctor.polyclinic_id" class="input">
                                <option value="">Belum ditentukan</option>
                                @foreach ($polyclinics as $poly)
                                    <option value="{{ $poly->id }}">{{ $poly->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div><label class="label">Spesialisasi</label><input name="specialization" x-model="editDoctor.specialization" class="input"></div>
                        <div class="grid grid-cols-2 gap-2">
                            <div><label class="label">No. SIP</label><input name="sip_number" x-model="editDoctor.sip_number" class="input"></div>
                            <div><label class="label">No. STR</label><input name="str_number" x-model="editDoctor.str_number" class="input"></div>
                        </div>
                        <label class="flex items-center gap-2 text-[11px] font-semibold">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editDoctor.is_active" class="rounded border-line text-primary-600"> Dokter aktif
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="btn-secondary" @click="editDoctor = null">Batal</button>
                            <button class="btn-primary">Simpan</button>
                        </div>
                    </form>
                </div>
            </div></template>
        </div>
    </div>

    {{-- Form terpisah: kirim uji suara & nyalakan/matikan suara (tidak boleh di dalam form pengaturan). --}}
    <form id="announce-test-form" method="POST" action="{{ route('settings.announce.test') }}" class="hidden">
        @csrf
    </form>
    <form id="announce-toggle-form" method="POST" action="{{ route('settings.announce.toggle') }}" class="hidden">
        @csrf
    </form>

    @push('scripts')
        @include('partials.announce-script')
    @endpush
</x-app-layout>