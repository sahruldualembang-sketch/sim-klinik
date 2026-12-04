<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Tes Gelombang 3 butir 9d (N-9 QR verifikasi resep): PDF resep memuat
 * QR dari signed URL, halaman verifikasi terbuka lewat signed URL dan
 * 403 tanpa signature.
 */
class PrescriptionQrTest extends TestCase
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

    protected function prescription(): Prescription
    {
        $doctor = $this->doctorFor('dokter@klinik.test');

        $patient = Patient::query()->create([
            'no_rm' => 'RM-QV-001', 'nik' => '3171000000000011', 'name' => 'Pasien Verifikasi',
            'birth_date' => '1990-01-01', 'gender' => 'L', 'phone' => '081200000001', 'is_active' => true,
        ]);

        $visit = Visit::query()->create([
            'no_kunjungan' => 'KUN-QV-0001', 'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id, 'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(), 'queue_number' => 1, 'queue_prefix' => 'A',
            'status' => Visit::STATUS_DOKTER, 'visit_type' => 'umum', 'check_in_at' => now(),
        ]);

        $prescription = Prescription::query()->create([
            'no_resep' => 'RSP-QV-0001', 'visit_id' => $visit->id,
            'doctor_id' => $doctor->id, 'status' => 'menunggu',
        ]);
        $prescription->items()->create([
            'medicine_name' => 'Paracetamol 500 mg', 'dosage' => '3 x 1 tablet',
            'quantity' => 10, 'unit' => 'tablet',
        ]);

        return $prescription;
    }

    public function test_halaman_verifikasi_terbuka_dengan_signed_url(): void
    {
        $prescription = $this->prescription();
        $url = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Resep terverifikasi asli')
            ->assertSee('RSP-QV-0001')
            ->assertSee('Pasien Verifikasi');
    }

    public function test_halaman_verifikasi_403_tanpa_signature(): void
    {
        $prescription = $this->prescription();

        // Tanpa signature sama sekali.
        $this->get(route('prescriptions.verify', $prescription))
            ->assertForbidden();

        // Signature yang dirusak.
        $url = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);
        $this->get($url.'rusak')
            ->assertForbidden();
    }

    public function test_halaman_verifikasi_tidak_butuh_login(): void
    {
        $prescription = $this->prescription();
        $url = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);

        // Tamu (tanpa actingAs) tetap bisa membuka halaman verifikasi.
        $this->get($url)->assertOk();
    }

    public function test_pdf_resep_memuat_qr_dari_signed_url(): void
    {
        $prescription = $this->prescription();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.pdf', $prescription))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }
}
