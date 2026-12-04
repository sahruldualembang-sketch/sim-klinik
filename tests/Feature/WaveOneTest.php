<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes Gelombang 1 (review SIM-Klinik):
 * - W-1: scoping dokter — dokter hanya melihat RME/resep/penunjang miliknya.
 * - W-2: apotek + BPJS disembunyikan dari UI, kode tetap utuh.
 * - W-4: tombol akun demo terkunci di belakang APP_DEMO / APP_ENV=local.
 */
class WaveOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    protected function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    protected function doctorFor(string $email): Doctor
    {
        return Doctor::query()->whereHas('user', fn ($query) => $query->where('email', $email))->firstOrFail();
    }

    protected function patient(string $name, string $noRm, string $nik): Patient
    {
        return Patient::query()->create([
            'no_rm' => $noRm,
            'nik' => $nik,
            'name' => $name,
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'phone' => '081200000001',
            'is_active' => true,
        ]);
    }

    protected function visitFor(Doctor $doctor, Patient $patient, string $no): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no,
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DIPANGGIL,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    /** Dua dokter, masing-masing punya kunjungan + RME + resep + penunjang. */
    protected function seedTwoDoctors(): array
    {
        $andi = $this->doctorFor('dokter@klinik.test');
        $maya = $this->doctorFor('dokter2@klinik.test');

        $patientAndi = $this->patient('Pasien Milik Andi', 'RM-W1-001', '3171000000000011');
        $patientMaya = $this->patient('Pasien Milik Maya', 'RM-W1-002', '3171000000000022');

        $visitAndi = $this->visitFor($andi, $patientAndi, 'KUN-W1-0001');
        $visitMaya = $this->visitFor($maya, $patientMaya, 'KUN-W1-0002');

        $recordAndi = MedicalRecord::query()->create([
            'visit_id' => $visitAndi->id, 'patient_id' => $patientAndi->id,
            'doctor_id' => $andi->id, 'diagnosis' => 'Demam', 'status' => 'final',
        ]);
        $recordMaya = MedicalRecord::query()->create([
            'visit_id' => $visitMaya->id, 'patient_id' => $patientMaya->id,
            'doctor_id' => $maya->id, 'diagnosis' => 'Batuk', 'status' => 'final',
        ]);

        $prescriptionAndi = Prescription::query()->create([
            'no_resep' => 'RSP-W1-0001', 'visit_id' => $visitAndi->id,
            'doctor_id' => $andi->id, 'status' => 'menunggu',
        ]);
        $prescriptionMaya = Prescription::query()->create([
            'no_resep' => 'RSP-W1-0002', 'visit_id' => $visitMaya->id,
            'doctor_id' => $maya->id, 'status' => 'menunggu',
        ]);

        $supportingAndi = SupportingRequest::query()->create([
            'no_permintaan' => 'LAB-W1-0001', 'visit_id' => $visitAndi->id,
            'doctor_id' => $andi->id, 'type' => 'lab',
            'examination_name' => 'Darah Lengkap', 'status' => 'menunggu',
        ]);
        $supportingMaya = SupportingRequest::query()->create([
            'no_permintaan' => 'LAB-W1-0002', 'visit_id' => $visitMaya->id,
            'doctor_id' => $maya->id, 'type' => 'lab',
            'examination_name' => 'Urine Lengkap', 'status' => 'menunggu',
        ]);

        return compact('andi', 'maya', 'visitAndi', 'visitMaya', 'recordAndi', 'recordMaya', 'prescriptionAndi', 'prescriptionMaya', 'supportingAndi', 'supportingMaya');
    }

    // ---------------------------------------------------------------- W-1

    public function test_dokter_hanya_melihat_rme_miliknya_di_daftar(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('medical-records.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Andi')
            ->assertDontSee('Pasien Milik Maya');

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('medical-records.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Maya')
            ->assertDontSee('Pasien Milik Andi');
    }

    public function test_dokter_tidak_dapat_membuka_rme_dokter_lain(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('medical-records.show', $data['visitMaya']))
            ->assertForbidden();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('medical-records.show', $data['visitAndi']))
            ->assertOk();
    }

    public function test_dokter_hanya_melihat_resep_dan_penunjang_miliknya(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Andi')
            ->assertDontSee('Pasien Milik Maya')
            ->assertSee('RSP-W1-0001')
            ->assertDontSee('RSP-W1-0002');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.show', $data['prescriptionMaya']))
            ->assertForbidden();

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('supporting.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Maya')
            ->assertDontSee('Pasien Milik Andi')
            ->assertSee('LAB-W1-0002')
            ->assertDontSee('LAB-W1-0001');

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('supporting.show', $data['supportingAndi']))
            ->assertForbidden();
    }

    public function test_admin_tetap_melihat_semua_rme_resep_dan_penunjang(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('medical-records.index'))
            ->assertOk()
            ->assertSee('Pasien Milik Andi')
            ->assertSee('Pasien Milik Maya');

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('prescriptions.index'))
            ->assertOk()
            ->assertSee('RSP-W1-0001')
            ->assertSee('RSP-W1-0002');

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('supporting.index'))
            ->assertOk()
            ->assertSee('LAB-W1-0001')
            ->assertSee('LAB-W1-0002');
    }

    // ---------------------------------------------------------------- W-2

    public function test_akun_farmasi_nonaktif_dan_tidak_dapat_login(): void
    {
        $this->assertFalse($this->user('farmasi@klinik.test')->is_active);

        $this->post('/login', [
            'email' => 'farmasi@klinik.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_tombol_demo_tidak_menampilkan_farmasi(): void
    {
        config(['app.demo' => true]);

        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('Akun demo', $html);
        $this->assertStringContainsString('dokter@klinik.test', $html);
        $this->assertStringNotContainsString('farmasi@klinik.test', $html);
    }

    public function test_halaman_resep_tidak_menampilkan_status_farmasi(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.index'))
            ->assertOk()
            ->assertDontSee('Siap Diambil')
            ->assertDontSee('Diserahkan ke pasien');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.show', $data['prescriptionAndi']))
            ->assertOk()
            ->assertDontSee('Dikirim ke farmasi')
            ->assertDontSee('Sedang disiapkan')
            ->assertDontSee('Proses Resep')
            ->assertSee('Baru Dibuat');
    }

    public function test_form_buat_resep_memakai_teks_cetak_bukan_kirim_ke_farmasi(): void
    {
        $data = $this->seedTwoDoctors();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.create', ['visit_id' => $data['visitAndi']->id]))
            ->assertOk()
            ->assertSee('Simpan & Cetak Resep', false)
            ->assertDontSee('Kirim ke Farmasi');
    }

    public function test_halaman_integrasi_tidak_menampilkan_apotek_dan_bpjs(): void
    {
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('integrations.index'))
            ->assertOk()
            ->assertDontSee('Apotek Mitra Sehat')
            ->assertDontSee('Asuransi / BPJS')
            ->assertSee('Laboratorium Prodia')
            ->assertSee('Radiologi Citra Medika');
    }

    public function test_form_pendaftaran_tidak_menawarkan_asuransi(): void
    {
        $this->actingAs($this->user('pendaftaran@klinik.test'))
            ->get(route('registrations.create'))
            ->assertOk()
            ->assertDontSee('value="asuransi"');
    }

    public function test_form_kasir_tidak_menawarkan_metode_asuransi(): void
    {
        $data = $this->seedTwoDoctors();
        $invoice = Invoice::query()->create([
            'no_invoice' => 'INV-W1-0001',
            'visit_id' => $data['visitAndi']->id,
            'patient_id' => $data['visitAndi']->patient_id,
            'subtotal' => 100000,
            'grand_total' => 100000,
            'status' => 'belum_bayar',
        ]);

        $this->actingAs($this->user('kasir@klinik.test'))
            ->get(route('cashier.show', $invoice))
            ->assertOk()
            ->assertDontSee('value="asuransi"');
    }

    public function test_matriks_peran_dan_form_pengguna_tidak_menampilkan_farmasi(): void
    {
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('roles.index'))
            ->assertOk()
            ->assertDontSee('Petugas Farmasi');

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('users.create'))
            ->assertOk()
            ->assertDontSee('Petugas Farmasi')
            ->assertSee('Kasir');
    }

    // ---------------------------------------------------------------- W-4

    public function test_tombol_demo_tersembunyi_saat_app_demo_false(): void
    {
        config(['app.demo' => false]);

        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringNotContainsString('Akun demo', $html);
        $this->assertStringNotContainsString('admin@klinik.test', $html);
    }
}
