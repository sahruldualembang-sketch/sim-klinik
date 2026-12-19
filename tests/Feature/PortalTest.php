<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorScheduleOverride;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Tes Gelombang 3 (N-10 + W-5): portal reservasi online publik.
 */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    protected function doctor(): Doctor
    {
        return Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'dokter@klinik.test'))->firstOrFail();
    }

    protected function payload(array $overrides = []): array
    {
        $doctor = $this->doctor();

        return array_merge([
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'name' => 'Pasien Portal',
            'nik' => '3171000000000099',
            'birth_date' => '1990-05-05',
            'gender' => 'P',
            'phone' => '0812999888777',
            'address' => 'Jl. Portal No. 1',
            'allergies' => 'Penisilin',
            'complaint' => 'Demam sejak kemarin',
        ], $overrides);
    }

    public function test_form_reservasi_dapat_dibuka_tanpa_login(): void
    {
        $this->get('/reservasi')
            ->assertOk()
            ->assertSee('Reservasi Online')
            ->assertSee('Nama lengkap pasien');
    }

    public function test_reservasi_berhasil_membuat_kunjungan_menunggu_dan_redirect_konfirmasi(): void
    {
        $response = $this->followingRedirects()->post('/reservasi', $this->payload());

        $response->assertOk()->assertSee('Reservasi Berhasil')->assertSee('A-001');

        // Refresh halaman konfirmasi tetap menampilkan nomor antrean (tidak pindah ke form).
        $this->get(route('portal.confirmation'))
            ->assertOk()
            ->assertSee('Reservasi Berhasil')
            ->assertSee('A-001');

        $visit = Visit::query()->whereDate('visit_date', today())->firstOrFail();
        $this->assertSame('menunggu', $visit->status);
        $this->assertSame('umum', $visit->visit_type);
        $this->assertNull($visit->check_in_at);
        $this->assertNull($visit->created_by);
        $this->assertSame('A-001', $visit->queue_code);
        $this->assertSame('Pasien Portal', $visit->patient->name);
    }

    public function test_reservasi_memakai_pasien_lama_bila_nomor_hp_sudah_terdaftar(): void
    {
        $existing = Patient::query()->create([
            'no_rm' => 'RM-910001',
            'nik' => '3171000000000101',
            'name' => 'Pasien Lama',
            'birth_date' => '1985-01-01',
            'gender' => 'L',
            'phone' => '0812999888777',
            'is_active' => true,
        ]);

        $this->post('/reservasi', $this->payload([
            'name' => 'Nama Baru Diabaikan',
            'birth_date' => '1985-01-01',
        ]))
            ->assertRedirect(route('portal.confirmation'));

        $this->assertSame(1, Patient::query()->where('phone', '0812999888777')->count());
        $visit = Visit::query()->firstOrFail();
        $this->assertSame($existing->id, $visit->patient_id);
        $this->assertSame('Pasien Lama', $visit->patient->name);
    }

    public function test_reservasi_tidak_menautkan_pasien_lama_dan_tidak_membocorkan_nama_bila_identitas_tidak_cocok(): void
    {
        $existing = Patient::query()->create([
            'no_rm' => 'RM-910003',
            'nik' => '3171000000000103',
            'name' => 'Rahasia Pasien Terdaftar',
            'birth_date' => '1985-01-01',
            'gender' => 'L',
            'phone' => '0812999888777',
            'is_active' => true,
        ]);

        $response = $this->followingRedirects()->post('/reservasi', $this->payload([
            'name' => 'Pengunjung Baru',
            'nik' => '3171000000000888',
            'birth_date' => '1995-07-07',
        ]));

        $response->assertOk()
            ->assertSee('Pengunjung Baru')
            ->assertDontSee('Rahasia Pasien Terdaftar');

        $this->assertSame(2, Patient::query()->where('phone', '0812999888777')->count());
        $visit = Visit::query()->latest('id')->firstOrFail();
        $this->assertNotSame($existing->id, $visit->patient_id);
    }

    public function test_reservasi_ditolak_bila_kuota_penuh(): void
    {
        $doctor = $this->doctor();

        DoctorScheduleOverride::query()->create([
            'doctor_id' => $doctor->id,
            'date' => today()->toDateString(),
            'is_available' => true,
            'start_time' => '08:00:00',
            'end_time' => '14:00:00',
            'quota' => 1,
            'reason' => 'Kuota pengujian',
        ]);

        $patient = Patient::query()->create([
            'no_rm' => 'RM-910002', 'nik' => '3171000000000102', 'name' => 'Pasien Penuh',
            'birth_date' => '1990-01-01', 'gender' => 'L', 'phone' => '081200000101', 'is_active' => true,
        ]);

        Visit::query()->create([
            'no_kunjungan' => 'KUN-PORTAL-0001', 'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id, 'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(), 'queue_number' => 1, 'queue_prefix' => 'A',
            'status' => Visit::STATUS_MENUNGGU, 'visit_type' => 'umum', 'check_in_at' => now(),
        ]);

        $this->post('/reservasi', $this->payload())
            ->assertSessionHasErrors('doctor_id');

        $this->assertSame(1, Visit::query()->count());
    }

    public function test_reservasi_ditolak_pada_tanggal_tanpa_jadwal(): void
    {
        // Hari Minggu tidak ada jadwal dokter (jadwal Senin–Sabtu).
        $sunday = Carbon::parse('next sunday')->toDateString();
        $this->assertLessThanOrEqual(today()->addDays(14)->toDateString(), $sunday);

        $this->post('/reservasi', $this->payload(['visit_date' => $sunday]))
            ->assertSessionHasErrors('doctor_id');

        $this->assertSame(0, Visit::query()->count());
    }

    public function test_reservasi_ditolak_lebih_dari_14_hari(): void
    {
        $this->post('/reservasi', $this->payload(['visit_date' => today()->addDays(15)->toDateString()]))
            ->assertSessionHasErrors('visit_date');
    }

    public function test_endpoint_jadwal_mengembalikan_ketersediaan_dan_sisa_kuota(): void
    {
        $doctor = $this->doctor();

        // Kuota Sabtu 12, hari lain 20 (ClinicSeeder).
        $expectedQuota = today()->dayOfWeek === 6 ? 12 : 20;

        $this->getJson('/reservasi/jadwal?doctor_id='.$doctor->id.'&date='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('quota', $expectedQuota)
            ->assertJsonPath('remaining', $expectedQuota);
    }

    public function test_konfirmasi_tanpa_session_redirect_ke_form(): void
    {
        $this->get('/reservasi/konfirmasi')->assertRedirect(route('portal.create'));
    }

    public function test_bukti_antrean_pdf_portal_dan_karcis_loket_dapat_diunduh(): void
    {
        $this->followingRedirects()->post('/reservasi', $this->payload())->assertOk()->assertSee('Unduh Bukti Antrean (PDF)');

        $visit = Visit::query()->latest('id')->firstOrFail();

        // Unsigned URL ke bukti portal harus ditolak 403.
        $this->get(route('portal.ticket', $visit))->assertForbidden();

        // Signed URL ke bukti portal mengunduh PDF valid.
        $signed = URL::signedRoute('portal.ticket', ['visit' => $visit, 'nama' => 'Pasien Portal']);
        $this->get($signed)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        // Petugas pendaftaran dapat mencetak karcis loket.
        $pendaftaran = User::query()->where('email', 'pendaftaran@klinik.test')->firstOrFail();
        $this->actingAs($pendaftaran)
            ->get(route('registrations.ticket', $visit))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_pengaturan_menampilkan_qr_pendaftaran_online_dan_pdf_poster(): void
    {
        $admin = User::query()->where('email', 'admin@klinik.test')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('QR Pendaftaran Online')
            ->assertSee(route('portal.create'), false)
            ->assertSee(route('settings.portal-qr.pdf'), false)
            ->assertSee('<svg', false);

        $this->actingAs($admin)
            ->get(route('settings.portal-qr.pdf'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        $dokter = User::query()->where('email', 'dokter@klinik.test')->firstOrFail();
        $this->actingAs($dokter)
            ->get(route('settings.portal-qr.pdf'))
            ->assertForbidden();
    }

    public function test_reservasi_mendukung_belum_tahu_dan_status_bpjs(): void
    {
        $this->get(route('portal.create'))
            ->assertOk()
            ->assertSee('Belum Tahu (Pilihkan Poli)')
            ->assertSee('Belum Tahu (Pilihkan Dokter)')
            ->assertSee('Apakah Anda terdaftar BPJS?')
            ->assertSee('Nomor BPJS');

        // Jika memilih terdaftar BPJS tanpa nomor BPJS, wajib ditolak.
        $this->post('/reservasi', $this->payload([
            'polyclinic_id' => 'belum_tahu',
            'doctor_id' => 'belum_tahu',
            'is_bpjs' => '1',
            'bpjs_number' => '',
        ]))->assertSessionHasErrors('bpjs_number');

        // Keluhan wajib diisi (tidak boleh kosong).
        $this->post('/reservasi', $this->payload([
            'complaint' => '',
        ]))->assertSessionHasErrors('complaint');

        // Jika memilih Belum Tahu dan mengisi nomor BPJS, berhasil tersimpan.
        $this->followingRedirects()
            ->post('/reservasi', $this->payload([
                'polyclinic_id' => 'belum_tahu',
                'doctor_id' => 'belum_tahu',
                'is_bpjs' => '1',
                'bpjs_number' => '0001234567890',
            ]))
            ->assertOk()
            ->assertSee('BPJS')
            ->assertSee('0001234567890')
            ->assertSee('Pantau Antrean Real-Time');

        $visit = Visit::query()->latest('id')->firstOrFail();
        $this->assertSame('asuransi', $visit->visit_type);
        $this->assertSame('0001234567890', $visit->bpjs_number);
        $this->assertSame('0001234567890', $visit->patient->bpjs_number);
        $this->assertSame('UMU', $visit->polyclinic->code);
        $this->assertStringContainsString('Belum tahu', (string) $visit->notes);
    }

    public function test_status_antrean_realtime_dan_penugasan_poli_dokter_oleh_cs(): void
    {
        $doctor = $this->doctor();
        $patient1 = Patient::query()->create([
            'no_rm' => 'RM-RT-001', 'nik' => '3171000000000801', 'name' => 'Pasien Satu',
            'birth_date' => '1990-01-01', 'gender' => 'L', 'phone' => '081200000801', 'is_active' => true,
        ]);
        $first = Visit::query()->create([
            'no_kunjungan' => 'KUN-RT-0001', 'patient_id' => $patient1->id,
            'polyclinic_id' => $doctor->polyclinic_id, 'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(), 'queue_number' => 1, 'queue_prefix' => 'A',
            'status' => Visit::STATUS_DIPANGGIL, 'called_at' => now(), 'visit_type' => 'umum',
        ]);

        // Pasien kedua mendaftar online.
        $this->post('/reservasi', $this->payload([
            'polyclinic_id' => 'belum_tahu',
            'doctor_id' => 'belum_tahu',
            'phone' => '081200000802',
            'nik' => '3171000000000802',
        ]))->assertRedirect(route('portal.confirmation'));

        $second = Visit::query()->latest('id')->firstOrFail();

        // Unsigned status URL ditolak 403.
        $this->get(route('portal.status', $second))->assertForbidden();

        // Signed status URL mengembalikan antrean sedang dipanggil & sisa antrean di depan.
        $signedStatus = URL::signedRoute('portal.status', ['visit' => $second]);
        $this->getJson($signedStatus)
            ->assertOk()
            ->assertJsonPath('my_queue_code', $second->queue_code)
            ->assertJsonPath('current_called_code', $first->queue_code)
            ->assertJsonPath('ahead_count', 0)
            ->assertJsonPath('my_status', Visit::STATUS_MENUNGGU);

        // Petugas pendaftaran/CS memindahkan poli & dokter (mis. ke Poli Gigi).
        $gigiDoctor = Doctor::query()
            ->whereHas('polyclinic', fn ($q) => $q->where('code', 'GIG'))
            ->firstOrFail();
        $pendaftaran = User::query()->where('email', 'pendaftaran@klinik.test')->firstOrFail();

        $this->actingAs($pendaftaran)
            ->patch(route('registrations.assign', $second), [
                'polyclinic_id' => $gigiDoctor->polyclinic_id,
                'doctor_id' => $gigiDoctor->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $second->refresh();
        $this->assertSame($gigiDoctor->polyclinic_id, $second->polyclinic_id);
        $this->assertSame($gigiDoctor->id, $second->doctor_id);
        $this->assertStringStartsWith('B-', $second->queue_code);

        // Jika pasien kembali ke halaman /reservasi, antrean aktif tetap muncul agar bisa dibuka lagi.
        $this->get(route('portal.create'))
            ->assertOk()
            ->assertSee('Reservasi Aktif Anda')
            ->assertSee('Lihat Antrean Saya')
            ->assertSee(route('portal.confirmation'), false);

        // Lintas perangkat (session kosong): pasien bisa cek antrean memakai No. HP + tanggal lahir.
        $this->flushSession();
        $this->followingRedirects()
            ->post(route('portal.lookup'), [
                'lookup_query' => '081200000802',
                'lookup_birth_date' => '1990-05-05',
            ])
            ->assertOk()
            ->assertSee($second->queue_code)
            ->assertSee('Pantau Antrean Real-Time');

        // Setelah kunjungan selesai, kartu Reservasi Aktif Anda otomatis hilang dari /reservasi.
        $second->update(['status' => Visit::STATUS_SELESAI, 'finished_at' => now()]);
        $this->get(route('portal.create'))
            ->assertOk()
            ->assertDontSee('Reservasi Aktif Anda');
    }
}
