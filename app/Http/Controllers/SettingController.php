<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClinicSettingRequest;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Service;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Support\SettingCache;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SettingController extends Controller
{
    public function edit()
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $settings = ClinicSetting::query()->firstOrCreate([], [
            'name' => 'Nama Klinik',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
        ]);

        $polyclinics = Polyclinic::query()->withCount(['doctors', 'visits'])->orderBy('sort_order')->get();
        $services = Service::query()->orderBy('category')->orderBy('name')->get();
        $doctors = Doctor::query()
            ->with(['user', 'polyclinic'])
            ->withCount('schedules')
            ->orderBy('id')
            ->get();
        $doctorUsers = User::query()
            ->role('dokter')
            ->whereDoesntHave('doctor')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

        // Nama perangkat audio yang akan dipakai untuk pengumuman. Hanya
        // informasi; null bila tidak bisa dideteksi (mis. server tanpa audio).
        $announce = app(AnnouncementService::class);

        $outputDevice = $announce->outputDevice();

        // Apakah mesin suara benar-benar siap di komputer ini. Tanpa ini,
        // halaman terlihat normal padahal tidak akan ada suara sama sekali.
        $announceReadiness = $announce->readiness();

        $portalUrl = route('portal.create');
        $portalQrSvg = (string) QrCode::format('svg')->size(180)->margin(1)->generate($portalUrl);

        return view('settings.edit', compact(
            'settings', 'polyclinics', 'services', 'doctors', 'doctorUsers',
            'days', 'outputDevice', 'announceReadiness', 'portalUrl', 'portalQrSvg',
        ));
    }

    /**
     * Unduh poster A4 QR Code Pendaftaran Online untuk ditempel di klinik.
     */
    public function portalQrPdf()
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $clinic = setting();
        $portalUrl = route('portal.create');
        $qrFormat = extension_loaded('imagick') ? 'png' : 'svg';
        $qrMime = $qrFormat === 'png' ? 'image/png' : 'image/svg+xml';
        $qrCode = base64_encode((string) QrCode::format($qrFormat)->size(260)->margin(1)->generate($portalUrl));

        $pdf = Pdf::loadView('settings.portal-qr-pdf', [
            'clinic' => $clinic,
            'portalUrl' => $portalUrl,
            'qrCode' => $qrCode,
            'qrMime' => $qrMime,
        ])->setPaper('a4');

        return $pdf->stream('qr-pendaftaran-online.pdf');
    }

    public function update(ClinicSettingRequest $request)
    {
        $settings = ClinicSetting::query()->firstOrCreate([]);
        $data = $request->validated();

        // Checkbox tidak dikirim browser saat tidak dicentang, jadi nilainya
        // harus di-set eksplisit agar bisa dimatikan kembali.
        $data['announce_doctor'] = $request->boolean('announce_doctor');

        // Suara pengumuman punya tombol khusus di kartu "Suara pengumuman".
        // Jangan diubah lewat form profil: kalau ikut di-set di sini,
        // menyimpan profil akan mematikan suara tanpa disadari.
        unset($data['announce_sound_enabled']);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('clinic', 'public');
        }

        $settings->update($data);

        // Cache pengaturan per request harus dibuang agar perubahan langsung
        // terpakai pada request yang sama (mis. redirect lalu render ulang).
        SettingCache::forget();

        activity('pengaturan')
            ->causedBy($request->user())
            ->withProperties(['name' => $settings->name])
            ->log('Memperbarui pengaturan klinik');

        return back()->with('success', 'Pengaturan klinik berhasil disimpan.');
    }

    /**
     * Uji suara: putar kalimat uji lewat speaker perangkat ini.
     *
     * Sebelumnya uji suara dikirim ke layar TV sebagai token, lalu browser
     * TV yang membacakannya. Cara itu bergantung pada izin audio browser
     * (harus ada klik di layar TV) dan menunggu polling 5 detik, sehingga
     * tombol terasa "tidak berbunyi". Sekarang suara diputar langsung oleh
     * server, jadi tombol ditekan -> langsung terdengar.
     */
    public function testAnnouncement(Request $request)
    {
        abort_unless($request->user()?->can('settings.manage'), 403);

        $settings = ClinicSetting::query()->firstOrCreate([]);
        $settings->update(['announce_test_sent_at' => now()]);

        SettingCache::forget();

        $text = setting('announce_test_text')
            ?: 'Uji suara pengumuman antrean. Nomor antrean B 0 0 3, silakan menuju Poli Gigi.';

        $played = app(\App\Services\AnnouncementService::class)->speakOnce($text);

        activity('pengaturan')
            ->causedBy($request->user())
            ->withProperties(['played' => $played])
            ->log('Menguji suara pengumuman antrean');

        if (! $played) {
            return back()
                ->with('announce_browser_text', $text)
                ->with('success', 'Uji suara diputar melalui browser perangkat ini.');
        }

        $device = app(\App\Services\AnnouncementService::class)->outputDevice();

        return back()
            ->with('announce_browser_text', $text)
            ->with('success', 'Uji suara diputar sekarang'
                . ($device ? " lewat {$device} dan browser." : ' lewat browser.'));
    }

    /**
     * Nyalakan/matikan pengumuman suara tanpa harus menyimpan seluruh form.
     */
    public function toggleAnnouncement(Request $request)
    {
        abort_unless($request->user()?->can('settings.manage'), 403);

        $settings = ClinicSetting::query()->firstOrCreate([]);
        $enabled = ! (bool) $settings->announce_sound_enabled;

        $settings->update(['announce_sound_enabled' => $enabled]);
        SettingCache::forget();

        activity('pengaturan')
            ->causedBy($request->user())
            ->withProperties(['enabled' => $enabled])
            ->log($enabled ? 'Mengaktifkan suara pengumuman antrean' : 'Menonaktifkan suara pengumuman antrean');

        return back()->with('success', $enabled
            ? 'Suara pengumuman diaktifkan. Nomor yang dipanggil akan diumumkan.'
            : 'Suara pengumuman dinonaktifkan. Nomor tetap tampil di layar, tanpa suara.');
    }

    public function storePolyclinic(Request $request)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'alpha_num', 'unique:polyclinics,code'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'between:0,99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        Polyclinic::query()->create(array_merge($data, [
            'is_active' => true,
            'color' => ! empty($data['color']) ? $data['color'] : '#4f46e5',
            'sort_order' => $data['sort_order'] ?? 0,
        ]));

        return back()->with('success', 'Poli baru berhasil ditambahkan.');
    }

    public function updatePolyclinic(Request $request, Polyclinic $polyclinic)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'alpha_num', Rule::unique('polyclinics', 'code')->ignore($polyclinic->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'between:0,99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $polyclinic->update(array_merge($data, [
            'is_active' => $request->boolean('is_active'),
            'color' => ! empty($data['color']) ? $data['color'] : ($polyclinic->color ?: '#4f46e5'),
            'sort_order' => $data['sort_order'] ?? $polyclinic->sort_order ?? 0,
        ]));

        return back()->with('success', 'Data poli berhasil diperbarui.');
    }

    public function destroyPolyclinic(Polyclinic $polyclinic)
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        if ($polyclinic->visits()->exists() || $polyclinic->doctors()->exists()) {
            return back()->with('error', 'Poli masih memiliki dokter atau riwayat kunjungan. Nonaktifkan saja untuk menjaga integritas data.');
        }

        $polyclinic->delete();

        return back()->with('success', 'Poli berhasil dihapus.');
    }

    public function storeService(Request $request)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', 'unique:services,code'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:konsultasi,tindakan,lab,radiologi,lainnya'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'unit' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        Service::query()->create(array_merge($data, [
            'is_active' => true,
            'unit' => ! empty($data['unit']) ? $data['unit'] : 'tindakan',
        ]));

        return back()->with('success', 'Layanan baru berhasil ditambahkan.');
    }

    public function updateService(Request $request, Service $service)
    {
        abort_unless($request->user()->can('settings.manage'), 403);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('services', 'code')->ignore($service->id)],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:konsultasi,tindakan,lab,radiologi,lainnya'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'unit' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $service->update(array_merge($data, [
            'is_active' => $request->boolean('is_active'),
            'unit' => ! empty($data['unit']) ? $data['unit'] : ($service->unit ?: 'tindakan'),
        ]));

        return back()->with('success', 'Layanan berhasil diperbarui.');
    }

    public function destroyService(Service $service)
    {
        abort_unless(auth()->user()->can('settings.manage'), 403);

        if ($service->procedures()->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('warning', 'Layanan sudah digunakan pada riwayat tindakan, sehingga dinonaktifkan (tidak dihapus).');
        }

        $service->delete();

        return back()->with('success', 'Layanan berhasil dihapus.');
    }
}
