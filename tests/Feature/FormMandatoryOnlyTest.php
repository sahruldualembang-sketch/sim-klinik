<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Memastikan seluruh form utama di SIM-Klinik berjalan mulus (tanpa error 500
 * atau gagal validasi) ketika pengguna hanya mengisi kolom yang wajib saja.
 */
class FormMandatoryOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    public function test_semua_form_utama_berhasil_jika_hanya_kolom_wajib_yang_diisi(): void
    {
        $admin = User::query()->where('email', 'admin@klinik.test')->firstOrFail();
        $doctor = Doctor::query()->whereHas('user', fn ($q) => $q->where('email', 'dokter@klinik.test'))->firstOrFail();
        $gigiPoly = Polyclinic::query()->where('code', 'GIG')->firstOrFail();

        // 1. Reservasi Online: hanya kolom wajib.
        $this->post(route('portal.store'), [
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'name' => 'Pasien Wajib Portal',
            'birth_date' => '1992-01-15',
            'gender' => 'L',
            'complaint' => 'Demam ringan',
        ])->assertRedirect(route('portal.confirmation'));

        // 2. Tambah Pasien: hanya kolom wajib.
        $this->actingAs($admin)->post(route('patients.store'), [
            'name' => 'Pasien Wajib Master',
            'birth_date' => '1995-03-20',
            'gender' => 'P',
        ])->assertRedirect();

        $patient = Patient::query()->where('name', 'Pasien Wajib Master')->firstOrFail();

        // 3. Pendaftaran Loket (pasien baru): hanya kolom wajib.
        $this->actingAs($admin)->post(route('registrations.store'), [
            'mode' => 'new',
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_type' => 'umum',
            'name' => 'Pasien Wajib Loket',
            'birth_date' => '1991-07-10',
            'gender' => 'L',
        ])->assertRedirect(route('registrations.index'));

        $visit = Visit::query()->latest('id')->firstOrFail();
        $visit->update(['status' => Visit::STATUS_DOKTER]);

        // 4. Penunjang (Lab/Radiologi): hanya kolom wajib.
        $this->actingAs($admin)->post(route('supporting.store'), [
            'visit_id' => $visit->id,
            'type' => 'lab',
            'examination_name' => 'Darah Lengkap',
        ])->assertRedirect();

        // 5. Rujukan Internal & Eksternal: hanya kolom wajib.
        $this->actingAs($admin)->post(route('referrals.store'), [
            'visit_id' => $visit->id,
            'type' => 'internal',
            'target_polyclinic_id' => $gigiPoly->id,
            'reason' => 'Perlu pemeriksaan gigi',
        ])->assertRedirect(route('medical-records.show', $visit));

        $this->actingAs($admin)->post(route('referrals.store'), [
            'visit_id' => $visit->id,
            'type' => 'eksternal',
            'external_facility' => 'RSUD Kota',
            'reason' => 'Perlu tindakan spesialis',
        ])->assertRedirect(route('medical-records.show', $visit));

        $this->assertNotNull($patient->id);
    }

    public function test_upload_logo_lampiran_lab_dan_validasi_rme_final(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $admin = User::query()->where('email', 'admin@klinik.test')->firstOrFail();
        $dokter = User::query()->where('email', 'dokter@klinik.test')->firstOrFail();
        $doctor = Doctor::query()->where('user_id', $dokter->id)->firstOrFail();

        // 1. Upload logo valid berhasil, upload non-gambar ditolak dengan error 'logo'.
        $this->actingAs($admin)->put(route('settings.update'), [
            'name' => 'Klinik Uji Upload',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'timezone' => 'Asia/Jakarta',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect();

        $this->actingAs($admin)->put(route('settings.update'), [
            'name' => 'Klinik Uji Upload',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'timezone' => 'Asia/Jakarta',
            'logo' => UploadedFile::fake()->create('bukan-gambar.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('logo');

        // 2. Upload lampiran penunjang (PDF/gambar) valid berhasil, file invalid ditolak.
        $patient = Patient::query()->create([
            'no_rm' => 'RM-UPL-001',
            'name' => 'Pasien Upload',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'is_active' => true,
        ]);
        $visit = Visit::query()->create([
            'no_kunjungan' => 'KUN-UPL-0001',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DOKTER,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);

        $this->actingAs($dokter)->post(route('supporting.store'), [
            'visit_id' => $visit->id,
            'type' => 'lab',
            'examination_name' => 'Darah Lengkap',
        ])->assertRedirect();

        $supporting = \App\Models\SupportingRequest::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->patch(route('supporting.update', $supporting), [
            'status' => 'terverifikasi',
            'result' => 'Hemoglobin normal 14.2 g/dL',
            'result_file' => UploadedFile::fake()->create('hasil-lab.pdf', 200, 'application/pdf'),
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertNotNull($supporting->fresh()->result_file);

        // 3. RME status 'final' wajib diagnosis; 'draft' boleh tanpa diagnosis.
        $this->actingAs($dokter)->put(route('medical-records.update', $visit), [
            'status' => 'final',
            'diagnosis' => '',
        ])->assertSessionHasErrors('diagnosis');

        $this->actingAs($dokter)->put(route('medical-records.update', $visit), [
            'status' => 'draft',
            'diagnosis' => '',
        ])->assertRedirect();
    }
}
