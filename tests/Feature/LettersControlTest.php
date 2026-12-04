<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes Gelombang 2 butir 8 (N-5 surat rujukan/keterangan, N-6 daftar
 * jadwal kontrol).
 */
class LettersControlTest extends TestCase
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
            'status' => Visit::STATUS_DOKTER,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    /** Dua dokter; Andi punya kontrol besok, Maya punya kontrol kemarin (terlewat). */
    protected function seedControlData(): array
    {
        $andi = $this->doctorFor('dokter@klinik.test');
        $maya = $this->doctorFor('dokter2@klinik.test');

        $patientAndi = $this->patient('Pasien Kontrol Andi', 'RM-KT-001', '3171000000000011');
        $patientMaya = $this->patient('Pasien Kontrol Maya', 'RM-KT-002', '3171000000000022');

        $visitAndi = $this->visitFor($andi, $patientAndi, 'KUN-KT-0001');
        $visitMaya = $this->visitFor($maya, $patientMaya, 'KUN-KT-0002');

        $recordAndi = MedicalRecord::query()->create([
            'visit_id' => $visitAndi->id, 'patient_id' => $patientAndi->id,
            'doctor_id' => $andi->id, 'diagnosis' => 'Demam',
            'follow_up_date' => today()->addDay()->toDateString(), 'status' => 'final',
        ]);
        $recordMaya = MedicalRecord::query()->create([
            'visit_id' => $visitMaya->id, 'patient_id' => $patientMaya->id,
            'doctor_id' => $maya->id, 'diagnosis' => 'Batuk',
            'follow_up_date' => today()->subDay()->toDateString(), 'status' => 'final',
        ]);

        return compact('andi', 'maya', 'visitAndi', 'visitMaya', 'recordAndi', 'recordMaya');
    }

    // ---------------------------------------------------------------- N-5

    public function test_surat_rujukan_pdf_200_dan_memuat_nomor_surat(): void
    {
        $data = $this->seedControlData();

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('letters.referral', $data['visitAndi']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        $data['visitAndi']->load(['patient', 'polyclinic', 'doctor.user', 'medicalRecord']);
        $number = 'SRJ-'.now()->format('Ymd').'-'.str_pad((string) $data['visitAndi']->id, 4, '0', STR_PAD_LEFT);
        $html = view('letters.referral-pdf', [
            'visit' => $data['visitAndi'],
            'record' => $data['visitAndi']->medicalRecord,
            'clinic' => setting(),
            'number' => $number,
            'destination' => 'RSUD Rujukan',
        ])->render();

        $this->assertStringContainsString($number, $html);
        $this->assertStringContainsString('SURAT RUJUKAN', $html);
        $this->assertStringContainsString('Pasien Kontrol Andi', $html);
        $this->assertStringContainsString('RSUD Rujukan', $html);
        $this->assertStringContainsString('Demam', $html);
    }

    public function test_surat_keterangan_sakit_dan_sehat(): void
    {
        $data = $this->seedControlData();

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('letters.certificate', ['visit' => $data['visitAndi'], 'jenis' => 'sakit', 'lama_istirahat' => 5]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);

        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('letters.certificate', ['visit' => $data['visitAndi'], 'jenis' => 'sehat']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $data['visitAndi']->load(['patient', 'polyclinic', 'doctor.user', 'medicalRecord']);
        $number = 'SKT-'.now()->format('Ymd').'-'.str_pad((string) $data['visitAndi']->id, 4, '0', STR_PAD_LEFT);

        $sakit = view('letters.certificate-pdf', [
            'visit' => $data['visitAndi'], 'record' => $data['visitAndi']->medicalRecord,
            'clinic' => setting(), 'number' => $number, 'type' => 'sakit', 'restDays' => 5,
        ])->render();
        $this->assertStringContainsString($number, $sakit);
        $this->assertStringContainsString('SURAT KETERANGAN SAKIT', $sakit);
        $this->assertStringContainsString('5 hari', $sakit);

        $sehat = view('letters.certificate-pdf', [
            'visit' => $data['visitAndi'], 'record' => $data['visitAndi']->medicalRecord,
            'clinic' => setting(), 'number' => $number, 'type' => 'sehat', 'restDays' => 3,
        ])->render();
        $this->assertStringContainsString('SURAT KETERANGAN SEHAT', $sehat);
        $this->assertStringContainsString('dalam keadaan sehat', $sehat);
    }

    public function test_dokter_tidak_dapat_mengunduh_surat_kunjungan_dokter_lain(): void
    {
        $data = $this->seedControlData();

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('letters.referral', $data['visitAndi']))
            ->assertForbidden();

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('letters.certificate', $data['visitAndi']))
            ->assertForbidden();
    }

    // ---------------------------------------------------------------- N-6

    public function test_daftar_kontrol_filter_mendatang_dan_terlewat(): void
    {
        $this->seedControlData();

        $response = $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', ['status' => 'mendatang']));
        $response->assertOk()
            ->assertSee('Pasien Kontrol Andi')
            ->assertDontSee('Pasien Kontrol Maya');

        $response = $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', ['status' => 'terlewat']));
        $response->assertOk()
            ->assertSee('Pasien Kontrol Maya')
            ->assertDontSee('Pasien Kontrol Andi');

        $response = $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', ['status' => 'semua']));
        $response->assertOk()
            ->assertSee('Pasien Kontrol Andi')
            ->assertSee('Pasien Kontrol Maya');
    }

    public function test_daftar_kontrol_filter_tanggal_poli_dan_dokter(): void
    {
        $data = $this->seedControlData();

        // Rentang tanggal yang hanya mencakup kontrol besok.
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', [
                'status' => 'semua',
                'from' => today()->addDay()->toDateString(),
                'to' => today()->addDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Pasien Kontrol Andi')
            ->assertDontSee('Pasien Kontrol Maya');

        // Filter dokter Maya saja.
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', ['status' => 'semua', 'doctor_id' => $data['maya']->id]))
            ->assertOk()
            ->assertSee('Pasien Kontrol Maya')
            ->assertDontSee('Pasien Kontrol Andi');

        // Filter poli Andi saja.
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index', ['status' => 'semua', 'polyclinic_id' => $data['andi']->polyclinic_id]))
            ->assertOk()
            ->assertSee('Pasien Kontrol Andi')
            ->assertDontSee('Pasien Kontrol Maya');
    }

    public function test_dokter_hanya_melihat_kontrol_pasiennya_sendiri(): void
    {
        $this->seedControlData();

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('control.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee('Pasien Kontrol Andi')
            ->assertDontSee('Pasien Kontrol Maya');

        $this->actingAs($this->user('dokter2@klinik.test'))
            ->get(route('control.index', ['status' => 'semua']))
            ->assertOk()
            ->assertSee('Pasien Kontrol Maya')
            ->assertDontSee('Pasien Kontrol Andi');
    }

    public function test_menu_jadwal_kontrol_tampil_di_sidebar(): void
    {
        $this->actingAs($this->user('admin@klinik.test'))
            ->get(route('control.index'))
            ->assertOk()
            ->assertSee('Jadwal Kontrol');
    }
}
