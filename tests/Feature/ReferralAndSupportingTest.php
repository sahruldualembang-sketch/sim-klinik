<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Referral;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralAndSupportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    protected function seedActiveVisit(): array
    {
        $dokterUser = User::query()->where('email', 'dokter@klinik.test')->firstOrFail();
        $doctor = Doctor::query()->where('user_id', $dokterUser->id)->firstOrFail();

        $patient = Patient::query()->create([
            'no_rm' => 'RM-RJK-001',
            'nik' => '3171000000000901',
            'name' => 'Pasien Rujukan',
            'birth_date' => '1988-04-10',
            'gender' => 'L',
            'phone' => '081200000901',
            'address' => 'Jl. Melati No. 5',
            'allergies' => 'Seafood',
            'is_active' => true,
        ]);

        $visit = Visit::query()->create([
            'no_kunjungan' => 'KUN-RJK-0001',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DOKTER,
            'visit_type' => 'umum',
            'complaint' => 'Penglihatan kabur dan pusing',
            'check_in_at' => now(),
        ]);

        return compact('dokterUser', 'doctor', 'patient', 'visit');
    }

    public function test_dokter_dapat_membuat_rujukan_internal_antar_poli_dan_otomatis_buat_antrean(): void
    {
        ['dokterUser' => $dokterUser, 'visit' => $visit] = $this->seedActiveVisit();
        $gigiPoly = Polyclinic::query()->where('code', 'GIG')->firstOrFail();

        // Tidak boleh merujuk internal ke poli yang sama.
        $this->actingAs($dokterUser)
            ->post(route('referrals.store'), [
                'visit_id' => $visit->id,
                'type' => 'internal',
                'target_polyclinic_id' => $visit->polyclinic_id,
                'reason' => 'Tes poli sama',
            ])
            ->assertSessionHasErrors('target_polyclinic_id');

        // Merujuk ke Poli Gigi berhasil & otomatis membuat antrean di Poli Gigi.
        $this->actingAs($dokterUser)
            ->post(route('referrals.store'), [
                'visit_id' => $visit->id,
                'type' => 'internal',
                'target_polyclinic_id' => $gigiPoly->id,
                'reason' => 'Keluhan gigi berlubang perlu evaluasi dokter gigi',
                'clinical_summary' => 'TD 120/80 mmHg',
            ])
            ->assertRedirect(route('medical-records.show', $visit));

        $referral = Referral::query()->latest('id')->firstOrFail();
        $this->assertSame('internal', $referral->type);
        $this->assertSame($gigiPoly->id, $referral->target_polyclinic_id);
        $this->assertNotNull($referral->target_visit_id);

        $targetVisit = Visit::query()->findOrFail($referral->target_visit_id);
        $this->assertSame($gigiPoly->id, $targetVisit->polyclinic_id);
        $this->assertSame(Visit::STATUS_MENUNGGU, $targetVisit->status);
        $this->assertStringStartsWith('B-', $targetVisit->queue_code);

        $this->actingAs($dokterUser)
            ->get(route('referrals.index'))
            ->assertOk()
            ->assertSee($referral->no_rujukan)
            ->assertSee($gigiPoly->name);
    }

    public function test_dokter_dapat_membuat_rujukan_eksternal_dan_cetak_pdf(): void
    {
        ['dokterUser' => $dokterUser, 'visit' => $visit] = $this->seedActiveVisit();

        $this->actingAs($dokterUser)
            ->post(route('referrals.store'), [
                'visit_id' => $visit->id,
                'type' => 'eksternal',
                'external_facility' => 'RSUD Dr. Soetomo',
                'external_department' => 'Poli Mata',
                'reason' => 'Perlu pemeriksaan funduskopi lanjutan',
                'clinical_summary' => 'Visus menurun sejak 2 minggu',
            ])
            ->assertRedirect(route('medical-records.show', $visit));

        $referral = Referral::query()->latest('id')->firstOrFail();
        $this->assertSame('eksternal', $referral->type);
        $this->assertNull($referral->target_visit_id);

        $this->actingAs($dokterUser)
            ->get(route('referrals.pdf', $referral))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertSee('%PDF-', false);
    }

    public function test_petugas_laboratorium_dapat_mengisi_form_masuk_pasien_dengan_gejala_dan_alasan(): void
    {
        ['visit' => $visit] = $this->seedActiveVisit();
        $labUser = User::query()->where('email', 'laboratorium@klinik.test')->firstOrFail();

        $this->actingAs($labUser)
            ->get(route('supporting.create', ['visit_id' => $visit->id]))
            ->assertOk()
            ->assertSee('Biodata & kunjungan pasien', false)
            ->assertSee('Gejala / keluhan pasien masuk unit')
            ->assertSee('Alasan masuk Laboratorium / Radiologi');

        $this->actingAs($labUser)
            ->post(route('supporting.store'), [
                'visit_id' => $visit->id,
                'type' => 'radiologi',
                'examination_name' => 'Rontgen Thorax PA',
                'symptoms' => 'Batuk lama dan sesak saat beraktivitas',
                'entry_reason' => 'Evaluasi kondisi paru-paru',
                'clinical_notes' => 'Mohon hasil segera untuk dokter jaga',
            ])
            ->assertRedirect();

        $req = SupportingRequest::query()->latest('id')->firstOrFail();
        $this->assertSame('radiologi', $req->type);
        $this->assertSame('Batuk lama dan sesak saat beraktivitas', $req->symptoms);
        $this->assertSame('Evaluasi kondisi paru-paru', $req->entry_reason);

        $this->actingAs($labUser)
            ->get(route('supporting.show', $req))
            ->assertOk()
            ->assertSee('Batuk lama dan sesak saat beraktivitas')
            ->assertSee('Evaluasi kondisi paru-paru');
    }
}
