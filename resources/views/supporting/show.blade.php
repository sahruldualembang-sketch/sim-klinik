<x-app-layout>
    <x-slot name="title">{{ $supporting->no_permintaan }}</x-slot>

    <x-page-header :title="$supporting->examination_name" :subtitle="'Permintaan '.$supporting->no_permintaan.' · '.$supporting->visit?->patient?->name">
        <x-slot name="actions">
            <a href="{{ route('supporting.index', ['type' => $supporting->type]) }}" class="btn-secondary"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
            @can('medical-records.view')
                <a href="{{ route('medical-records.show', $supporting->visit) }}" class="btn-soft">Rekam Medis</a>
            @endcan
        </x-slot>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="card card-pad">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-50 text-primary-600">
                            <x-icon :name="$supporting->type === 'lab' ? 'flask' : 'scan'" class="h-5 w-5" />
                        </span>
                        <div>
                            <h2 class="text-[14px] font-extrabold text-ink">{{ $supporting->examination_name }}</h2>
                            <p class="text-[10.5px] font-semibold text-faint">{{ $supporting->type_label }} · {{ $supporting->no_permintaan }}</p>
                        </div>
                    </div>
                    <x-badge :status="$supporting->status" />
                </div>

                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-line bg-[#fafbfe] p-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Pasien</p>
                        <p class="mt-1 text-[12px] font-extrabold text-ink">{{ $supporting->visit?->patient?->name }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $supporting->visit?->patient?->no_rm }} · {{ $supporting->visit?->patient?->age }} tahun</p>
                        <p class="text-[10px] font-medium text-faint">{{ $supporting->visit?->patient?->phone ?: '—' }}</p>
                    </div>
                    <div class="rounded-xl border border-line bg-[#fafbfe] p-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Permintaan</p>
                        <p class="mt-1 text-[11.5px] font-bold text-ink">{{ $supporting->doctor?->user?->name ?? 'Dokter' }}</p>
                        <p class="text-[10px] font-semibold text-muted">{{ $supporting->visit?->polyclinic?->name }}</p>
                        <p class="text-[10px] font-medium text-faint">{{ $supporting->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}</p>
                    </div>
                </div>

                @if ($supporting->symptoms || $supporting->entry_reason || $supporting->clinical_notes)
                    <div class="mt-3 space-y-2.5">
                        @if ($supporting->symptoms)
                            <div class="rounded-xl border border-line p-3.5">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Gejala / keluhan masuk unit</p>
                                <p class="mt-1 whitespace-pre-line text-[11px] font-medium leading-relaxed text-ink/80">{{ $supporting->symptoms }}</p>
                            </div>
                        @endif
                        @if ($supporting->entry_reason)
                            <div class="rounded-xl border border-line p-3.5">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Alasan masuk {{ $supporting->type_label }}</p>
                                <p class="mt-1 whitespace-pre-line text-[11px] font-medium leading-relaxed text-ink/80">{{ $supporting->entry_reason }}</p>
                            </div>
                        @endif
                        @if ($supporting->clinical_notes)
                            <div class="rounded-xl border border-line p-3.5">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-faint">Catatan klinis</p>
                                <p class="mt-1 whitespace-pre-line text-[11px] font-medium leading-relaxed text-ink/80">{{ $supporting->clinical_notes }}</p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-[13.5px] font-extrabold text-ink">Hasil pemeriksaan</h2>
                        <p class="text-[10.5px] font-medium text-faint">Hasil akan otomatis tertaut ke rekam medis pasien.</p>
                    </div>
                    @if ($supporting->verified_at)
                        <span class="badge bg-emerald-50 text-emerald-700">Diverifikasi {{ $supporting->verified_at->format('d/m H:i') }}</span>
                    @endif
                </div>

                @if ($supporting->result)
                    <div class="mt-3 rounded-xl border border-line bg-[#fafbfe] p-4">
                        <p class="whitespace-pre-line text-[11.5px] font-medium leading-relaxed text-ink/85">{{ $supporting->result }}</p>
                    </div>
                @else
                    <div class="mt-3 rounded-xl border border-dashed border-line px-4 py-6 text-center">
                        <x-icon name="file" class="mx-auto h-6 w-6 text-faint" />
                        <p class="mt-2 text-[11px] font-semibold text-muted">Hasil belum tersedia.</p>
                    </div>
                @endif

                @if ($supporting->result_file)
                    <a href="{{ route('supporting.attachment', $supporting) }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center gap-2 rounded-xl border border-line px-3 py-2 text-[10.5px] font-bold text-primary-700 hover:bg-primary-50">
                        <x-icon name="file" class="h-4 w-4" /> Buka lampiran hasil
                    </a>
                @endif
            </div>

            @can('supporting.verify')
                @if ($supporting->status !== 'terverifikasi')
                    <div class="card card-pad">
                        <h2 class="text-[13.5px] font-extrabold text-ink">Input & verifikasi hasil</h2>
                        <form method="POST" action="{{ route('supporting.update', $supporting) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                            @csrf
                            @method('PATCH')
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="label">Status</label>
                                    <select name="status" class="input">
                                        @foreach (\App\Models\SupportingRequest::$statusLabels as $value => $label)
                                            @if ($value !== 'batal')
                                                <option value="{{ $value }}" @selected(old('status', $supporting->status) === $value)>{{ $label }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">Lampiran hasil <span class="font-medium text-faint">(PDF/JPG, maks 2 MB)</span></label>
                                    <input type="file" name="result_file" accept=".pdf,.jpg,.jpeg,.png" class="input py-2">
                                    @error('result_file') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label class="label">Hasil / interpretasi</label>
                                <textarea name="result" rows="4" class="input" placeholder="Tuliskan hasil pemeriksaan atau interpretasi…">{{ old('result', $supporting->result) }}</textarea>
                                @error('result') <p class="mt-1 text-[11px] font-semibold text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex justify-end">
                                <button class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Hasil</button>
                            </div>
                        </form>
                    </div>
                @endif
            @endcan
        </div>

        <aside class="space-y-4">
            <div class="card card-pad">
                <h3 class="text-[12.5px] font-extrabold text-ink">Alur status</h3>
                <div class="mt-3 space-y-3">
                    @foreach (['menunggu' => 'Dikirim dokter', 'diproses' => 'Dikerjakan unit', 'selesai' => 'Hasil tersedia', 'terverifikasi' => 'Diverifikasi'] as $status => $desc)
                        @php
                            $order = array_search($supporting->status, ['menunggu', 'diproses', 'selesai', 'terverifikasi'], true);
                            $position = array_search($status, ['menunggu', 'diproses', 'selesai', 'terverifikasi'], true);
                            $done = $order !== false && $position <= $order;
                        @endphp
                        <div class="flex gap-2.5">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full {{ $done ? 'bg-primary-600 text-white' : 'bg-[#f4f5fa] text-faint' }}">
                                @if ($done)<x-icon name="check" class="h-3 w-3" />@else<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif
                            </span>
                            <div>
                                <p class="text-[10.5px] font-bold {{ $done ? 'text-ink' : 'text-faint' }}">{{ ucfirst($status) }}</p>
                                <p class="text-[9.5px] font-medium text-muted">{{ $desc }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card card-pad bg-navy text-white">
                <x-icon name="shield" class="h-5 w-5 text-white/50" />
                <p class="mt-2 text-[11px] font-bold">Hasil terverifikasi</p>
                <p class="mt-1 text-[10px] font-medium leading-relaxed text-white/50">Hasil yang sudah diverifikasi menampilkan identitas verifikator dan waktu verifikasi pada rekam medis.</p>
            </div>
        </aside>
    </div>
</x-app-layout>