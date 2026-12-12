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
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;

/**
 * Tes Gelombang 2 butir 7 (N-1 iterasi resep, N-2 peringatan alergi)
 * dan Gelombang 3 butir 9d (N-9 QR verifikasi resep, sisi PDF).
 */
class PrescriptionIterationTest extends TestCase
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

    protected function patient(string $name, string $noRm, string $nik, ?string $allergies = null): Patient
    {
        return Patient::query()->create([
            'no_rm' => $noRm,
            'nik' => $nik,
            'name' => $name,
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'phone' => '081200000001',
            'allergies' => $allergies,
            'is_active' => true,
        ]);
    }

    protected function visitFor(Doctor $doctor, Patient $patient, string $no, int $queue = 1): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no,
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => $queue,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DOKTER,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    protected function payload(Visit $visit, array $overrides = []): array
    {
        return array_merge([
            'visit_id' => $visit->id,
            'items' => [
                ['medicine_name' => 'Paracetamol 500 mg', 'dosage' => '3 x 1 tablet', 'usage_rule' => 'Bila demam', 'quantity' => 10, 'unit' => 'tablet'],
            ],
        ], $overrides);
    }

    // ---------------------------------------------------------------- N-1

    public function test_iterasi_resep_disimpan_dan_tampil_di_detail(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $visit = $this->visitFor($doctor, $this->patient('Pasien Iter', 'RM-IT-001', '3171000000000011'), 'KUN-IT-0001');

        $response = $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, [
                'is_repeatable' => '1',
                'repeat_count' => 3,
            ]));

        $response->assertRedirect();
        $prescription = Prescription::query()->latest('id')->firstOrFail();
        $this->assertTrue($prescription->is_repeatable);
        $this->assertSame(3, $prescription->repeat_count);

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.show', $prescription))
            ->assertOk()
            ->assertSee('Boleh diulang ×3');
    }

    public function test_repeat_count_wajib_bila_boleh_diulang_dan_maksimal_lima(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $visit = $this->visitFor($doctor, $this->patient('Pasien Iter 2', 'RM-IT-002', '3171000000000022'), 'KUN-IT-0002');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, ['is_repeatable' => '1']))
            ->assertSessionHasErrors('repeat_count');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, ['is_repeatable' => '1', 'repeat_count' => 6]))
            ->assertSessionHasErrors('repeat_count');

        $this->assertSame(0, Prescription::query()->count());
    }

    public function test_resep_tanpa_iterasi_menyatakan_tidak_boleh_diulang(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $visit = $this->visitFor($doctor, $this->patient('Pasien Iter 3', 'RM-IT-003', '3171000000000033'), 'KUN-IT-0003');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit))
            ->assertRedirect();

        $prescription = Prescription::query()->latest('id')->firstOrFail();
        $this->assertFalse($prescription->is_repeatable);
        $this->assertNull($prescription->repeat_count);

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.show', $prescription))
            ->assertOk()
            ->assertSee('Tidak boleh diulang');
    }

    public function test_form_buat_resep_menampilkan_opsi_iterasi(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $visit = $this->visitFor($doctor, $this->patient('Pasien Iter 4', 'RM-IT-004', '3171000000000044'), 'KUN-IT-0004');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.create', ['visit_id' => $visit->id]))
            ->assertOk()
            ->assertSee('Boleh diulang (iter)')
            ->assertSee('Jumlah pengulangan');
    }

    // ---------------------------------------------------------------- N-2

    public function test_server_menolak_obat_yang_cocok_alergi_pasien(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Alergi', 'RM-AL-001', '3171000000000055', 'Penisilin, Udang');
        $visit = $this->visitFor($doctor, $patient, 'KUN-AL-0001');

        $response = $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, [
                'items' => [
                    ['medicine_name' => 'Penisilin 500 mg', 'dosage' => '3 x 1', 'quantity' => 10, 'unit' => 'tablet'],
                ],
            ]));

        $response->assertSessionHasErrors('items.0.medicine_name');
        $this->assertSame(0, Prescription::query()->count());
    }

    public function test_pencocokan_alergi_tidak_membedakan_huruf_besar_kecil(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Alergi 2', 'RM-AL-002', '3171000000000066', 'Penisilin');
        $visit = $this->visitFor($doctor, $patient, 'KUN-AL-0002');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, [
                'items' => [
                    ['medicine_name' => 'penisilin sirup 250 mg', 'quantity' => 1, 'unit' => 'botol'],
                ],
            ]))
            ->assertSessionHasErrors('items.0.medicine_name');
    }

    public function test_obat_tidak_cocok_alergi_diterima_dan_bukan_kata_utuh_tidak_ditolak(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Alergi 3', 'RM-AL-003', '3171000000000077', 'Penisilin, Udang');
        $visit = $this->visitFor($doctor, $patient, 'KUN-AL-0003');

        // Paracetamol: tidak ada kaitan dengan alergi.
        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit))
            ->assertRedirect();
        $this->assertSame(1, Prescription::query()->count());

        // Amoxicillin mengandung "cillin" tapi bukan kata utuh "penisilin"
        // — pencocokan kata utuh tidak boleh false-positive di sini.
        $visit2 = $this->visitFor($doctor, $patient, 'KUN-AL-0004', 2);
        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit2, [
                'items' => [
                    ['medicine_name' => 'Amoxicillin 500 mg', 'quantity' => 15, 'unit' => 'kapsul'],
                ],
            ]))
            ->assertRedirect();
        $this->assertSame(2, Prescription::query()->count());
    }

    public function test_pasien_tanpa_alergi_tidak_terkena_pemeriksaan(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Sehat', 'RM-AL-004', '3171000000000088', 'Tidak ada');
        $visit = $this->visitFor($doctor, $patient, 'KUN-AL-0005');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, [
                'items' => [
                    ['medicine_name' => 'Penisilin 500 mg', 'quantity' => 10, 'unit' => 'tablet'],
                ],
            ]))
            ->assertRedirect();
        $this->assertSame(1, Prescription::query()->count());
    }

    // ---------------------------------------------------------------- N-9 (sisi PDF)

    public function test_pdf_resep_memuat_iterasi_dan_qr_verifikasi(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $visit = $this->visitFor($doctor, $this->patient('Pasien QR', 'RM-QR-001', '3171000000000099'), 'KUN-QR-0001');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->post(route('prescriptions.store'), $this->payload($visit, [
                'is_repeatable' => '1',
                'repeat_count' => 2,
            ]))
            ->assertRedirect();

        $prescription = Prescription::query()->latest('id')->firstOrFail();
        $prescription->load(['visit.patient', 'visit.polyclinic', 'doctor.user', 'items']);

        // PDF lama tetap bisa diunduh dan berformat PDF valid.
        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('prescriptions.pdf', $prescription))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        // Isi tampilan PDF: iterasi + QR base64 + teks verifikasi.
        $verifyUrl = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);
        $qrFormat = extension_loaded('imagick') ? 'png' : 'svg';
        $qrMime = $qrFormat === 'png' ? 'image/png' : 'image/svg+xml';
        $html = view('prescriptions.pdf', [
            'prescription' => $prescription,
            'clinic' => setting(),
            'verifyUrl' => $verifyUrl,
            'qrMime' => $qrMime,
            'qrCode' => base64_encode((string) QrCode::format($qrFormat)->size(120)->generate($verifyUrl)),
        ])->render();

        $this->assertStringContainsString('Boleh diulang ×2', $html);
        $this->assertStringContainsString("data:{$qrMime};base64,", $html);
        $this->assertStringContainsString('Pindai untuk verifikasi keaslian resep', $html);
    }
}
