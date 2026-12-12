<?php

namespace Tests\Feature;

use App\Exports\ReportExport;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitProcedure;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityAndFlowHardeningTest extends TestCase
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
        return Doctor::query()->whereHas('user', fn ($q) => $q->where('email', $email))->firstOrFail();
    }

    protected function patient(string $name, string $noRm, string $nik): Patient
    {
        return Patient::query()->create([
            'no_rm' => $noRm,
            'nik' => $nik,
            'name' => $name,
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'phone' => '081200000999',
            'is_active' => true,
        ]);
    }

    protected static int $queueSeq = 1;

    protected function visitFor(Doctor $doctor, Patient $patient, string $no, string $status = Visit::STATUS_DOKTER): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no,
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => self::$queueSeq++,
            'queue_prefix' => 'A',
            'status' => $status,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    public function test_xss_escaping_pada_users_supporting_dan_settings(): void
    {
        $admin = $this->user('admin@klinik.test');
        $staff = $this->user('pendaftaran@klinik.test');
        $staff->update(['name' => "Budi');alert(1);//"]);

        $usersHtml = $this->actingAs($admin)->get(route('users.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-confirm-name="', $usersHtml);
        $this->assertStringNotContainsString("confirm('Nonaktifkan akun Budi');alert(1)", $usersHtml);

        $supportingHtml = $this->actingAs($admin)
            ->get(route('supporting.create', ['type' => "lab';alert(1);//"]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('x-data="{ type: \'lab\' }"', $supportingHtml);
        $this->assertStringNotContainsString('alert(1)', $supportingHtml);

        $settingsHtml = $this->actingAs($admin)
            ->get(route('settings.edit', ['tab' => "profil';alert(1);//"]))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString("tab: 'profil'", $settingsHtml);
        $this->assertStringNotContainsString('alert(1)', $settingsHtml);
    }

    public function test_api_v1_membatasi_scope_dokter_status_aktif_pencabutan_token_dan_per_page(): void
    {
        $andi = $this->doctorFor('dokter@klinik.test');
        $maya = $this->doctorFor('dokter2@klinik.test');

        $patientAndi = $this->patient('Pasien Andi API', 'RM-API-001', '3171000000001001');
        $patientMaya = $this->patient('Pasien Maya API', 'RM-API-002', '3171000000001002');

        $visitAndi = $this->visitFor($andi, $patientAndi, 'KUN-API-0001');
        $visitMaya = $this->visitFor($maya, $patientMaya, 'KUN-API-0002');

        $tokenRes = $this->postJson('/api/v1/auth/token', [
            'email' => 'dokter@klinik.test',
            'password' => 'password',
            'device_name' => 'dokter-app',
        ])->assertOk();

        $doctorToken = $tokenRes->json('token');

        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/patients?per_page=0')
            ->assertOk()
            ->assertSee('Pasien Andi API')
            ->assertDontSee('Pasien Maya API');

        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/patients/'.$patientMaya->id)
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/visits/'.$visitMaya->id)
            ->assertForbidden();

        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/visits/'.$visitAndi->id)
            ->assertOk()
            ->assertJsonPath('data.invoice', null);

        // Nonaktifkan user lewat UserController::update -> token dicabut & ditolak 403.
        $admin = $this->user('admin@klinik.test');
        $dokterUser = $this->user('dokter@klinik.test');
        $this->actingAs($admin)->put(route('users.update', $dokterUser), [
            'name' => $dokterUser->name,
            'email' => $dokterUser->email,
            'role' => 'dokter',
            'is_active' => '0',
        ])->assertRedirect(route('users.index'));

        $this->assertSame(0, $dokterUser->tokens()->count());
        app('auth')->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->getJson('/api/v1/patients')
            ->assertUnauthorized();
    }

    public function test_api_v1_menolak_token_user_nonaktif_dengan_403(): void
    {
        $dokterUser = $this->user('dokter@klinik.test');
        $dokterUser->update(['is_active' => false]);

        $residualToken = $dokterUser->createToken('residual', ['patients:read'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$residualToken)
            ->getJson('/api/v1/patients')
            ->assertForbidden()
            ->assertJson(['message' => 'Akun Anda telah dinonaktifkan.']);
    }

    public function test_manajemen_user_dan_profil_melindungi_admin_terakhir_dan_filter_role_invalid(): void
    {
        $admin = $this->user('admin@klinik.test');

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'tidak-ada']))
            ->assertOk();

        // Admin tunggal tidak bisa menonaktifkan diri sendiri di /profile.
        $this->actingAs($admin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        // Admin kedua dibuat lalu admin pertama tidak bisa menonaktifkan admin terakhir jika admin kedua nonaktif.
        $secondAdmin = User::factory()->create(['is_active' => false]);
        $secondAdmin->assignRole('admin');

        $this->actingAs($secondAdmin)
            ->put(route('users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'admin',
                'is_active' => '0',
            ])
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_rme_final_tidak_dapat_diturunkan_kembali_ke_draft(): void
    {
        $doctorUser = $this->user('dokter@klinik.test');
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien RME Lock', 'RM-RME-001', '3171000000002001');
        $visit = $this->visitFor($doctor, $patient, 'KUN-RME-0001');

        MedicalRecord::query()->create([
            'visit_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'ISPA',
            'status' => 'final',
            'finalized_at' => now(),
        ]);

        $this->actingAs($doctorUser)
            ->put(route('medical-records.update', $visit), [
                'diagnosis' => 'ISPA Berubah',
                'status' => 'draft',
                'reason' => 'Coba turunkan status',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('final', $visit->medicalRecord->fresh()->status);
    }

    public function test_kasir_dan_tindakan_menjaga_kunjungan_batal_kuitansi_dan_pembayaran_sebagian(): void
    {
        $kasir = $this->user('kasir@klinik.test');
        $perawat = $this->user('perawat@klinik.test');
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Kasir Flow', 'RM-KSR-001', '3171000000003001');

        $cancelledVisit = $this->visitFor($doctor, $patient, 'KUN-KSR-BTL', Visit::STATUS_BATAL);
        $this->actingAs($kasir)
            ->post(route('cashier.generate', $cancelledVisit))
            ->assertSessionHas('error');
        $this->assertDatabaseMissing('invoices', ['visit_id' => $cancelledVisit->id]);

        $activeVisit = $this->visitFor($doctor, $patient, 'KUN-KSR-001', Visit::STATUS_BAYAR);
        $service = Service::query()->where('category', 'tindakan')->firstOrFail();
        $procedure = VisitProcedure::query()->create([
            'visit_id' => $activeVisit->id,
            'service_id' => $service->id,
            'performed_by' => $perawat->id,
            'qty' => 1,
            'unit_price' => 100000,
            'subtotal' => 100000,
        ]);

        $invoice = Invoice::query()->create([
            'no_invoice' => 'INV-HARDEN-001',
            'visit_id' => $activeVisit->id,
            'patient_id' => $patient->id,
            'subtotal' => 150000,
            'discount' => 0,
            'grand_total' => 150000,
            'paid_amount' => 0,
            'status' => 'belum_bayar',
            'created_by' => $kasir->id,
        ]);

        // Kuitansi tagihan belum bayar tidak crash 500.
        $this->actingAs($kasir)
            ->get(route('cashier.receipt', $invoice))
            ->assertOk();

        // Pembayaran sebagian (Rp 50.000 dari Rp 150.000 -> sisa Rp 100.000).
        Payment::query()->create([
            'invoice_id' => $invoice->id,
            'no_payment' => 'PAY-HARDEN-001',
            'method' => 'tunai',
            'amount' => 50000,
            'cashier_id' => $kasir->id,
            'paid_at' => now(),
        ]);
        $invoice->update(['paid_amount' => 50000, 'status' => 'sebagian']);

        // Statistik kasir memakai remaining (100.000), bukan grand_total (150.000).
        $this->actingAs($kasir)
            ->get(route('cashier.index'))
            ->assertOk()
            ->assertSee('100.000')
            ->assertViewHas('stats', fn (array $stats) => $stats['unpaid_amount'] === 100000.0);

        // Hapus tindakan pada invoice sebagian ditolak agar tidak overpayment.
        $this->actingAs($perawat)
            ->delete(route('procedures.destroy', $procedure))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('visit_procedures', ['id' => $procedure->id]);
    }

    public function test_surat_menolak_perawat_kunjungan_batal_dan_tidak_bocor_diagnosis_di_surat_keterangan(): void
    {
        $perawat = $this->user('perawat@klinik.test');
        $dokterUser = $this->user('dokter@klinik.test');
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Surat', 'RM-SRT-001', '3171000000004001');

        $visit = $this->visitFor($doctor, $patient, 'KUN-SRT-0001');
        $record = MedicalRecord::query()->create([
            'visit_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'diagnosis' => 'Rahasia Medis Sensitif',
            'status' => 'final',
        ]);

        $this->actingAs($perawat)
            ->get(route('letters.certificate', $visit))
            ->assertForbidden();

        $cancelled = $this->visitFor($doctor, $patient, 'KUN-SRT-BTL', Visit::STATUS_BATAL);
        $this->actingAs($dokterUser)
            ->get(route('letters.referral', $cancelled))
            ->assertStatus(422);

        $html = view('letters.certificate-pdf', [
            'visit' => $visit->load(['patient', 'polyclinic', 'doctor.user']),
            'record' => $record,
            'clinic' => setting(),
            'number' => 'SKT-TEST-0001',
            'type' => 'sehat',
            'restDays' => 3,
        ])->render();
        $this->assertStringNotContainsString('Rahasia Medis Sensitif', $html);
    }

    public function test_setting_poli_dan_layanan_menangani_nilai_kosong_dan_validasi_hex_warna(): void
    {
        $admin = $this->user('admin@klinik.test');

        $this->actingAs($admin)
            ->post(route('settings.polyclinics.store'), [
                'code' => 'MAT',
                'name' => 'Poli Mata',
                'color' => '',
                'sort_order' => '',
            ])
            ->assertRedirect();

        $poly = Polyclinic::query()->where('code', 'MAT')->firstOrFail();
        $this->assertSame('#4f46e5', $poly->color);

        $this->actingAs($admin)
            ->post(route('settings.polyclinics.store'), [
                'code' => 'THT',
                'name' => 'Poli THT',
                'color' => 'red;background:url(x)',
            ])
            ->assertSessionHasErrors('color');

        $this->actingAs($admin)
            ->post(route('settings.services.store'), [
                'code' => 'TND-EMPTY',
                'name' => 'Tindakan Uji',
                'category' => 'tindakan',
                'price' => 25000,
                'unit' => '',
            ])
            ->assertRedirect();

        $service = Service::query()->where('code', 'TND-EMPTY')->firstOrFail();
        $this->assertSame('tindakan', $service->unit);
    }

    public function test_halaman_verifikasi_resep_batal_menampilkan_status_dibatalkan(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Resep Batal', 'RM-RSP-BTL', '3171000000005001');
        $visit = $this->visitFor($doctor, $patient, 'KUN-RSP-BTL');

        $prescription = Prescription::query()->create([
            'no_resep' => 'RSP-BTL-0001',
            'visit_id' => $visit->id,
            'doctor_id' => $doctor->id,
            'status' => 'batal',
        ]);

        $url = URL::signedRoute('prescriptions.verify', ['prescription' => $prescription]);

        $this->get($url)
            ->assertOk()
            ->assertSee('Resep dibatalkan')
            ->assertDontSee('Resep terverifikasi asli');
    }

    public function test_report_export_menetralisir_formula_injection(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('=SUM(A1)', 'RM-EXP-001', '3171000000006001');
        $visit = $this->visitFor($doctor, $patient, 'KUN-EXP-0001');
        $visit->load(['patient', 'polyclinic', 'doctor.user', 'invoice']);

        $export = new ReportExport([
            'type' => 'visits',
            'visits' => collect([$visit]),
        ]);

        $row = $export->collection()->first();
        $this->assertSame("'=SUM(A1)", $row[3]);
    }

    public function test_dokter_dapat_menandai_diberikan_atau_membatalkan_resep_miliknya_dan_ditolak_untuk_dokter_lain(): void
    {
        $andiUser = $this->user('dokter@klinik.test');
        $mayaUser = $this->user('dokter2@klinik.test');
        $andi = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Status Resep', 'RM-RSP-ACT', '3171000000007001');
        $visit = $this->visitFor($andi, $patient, 'KUN-RSP-ACT');

        $prescription1 = Prescription::query()->create([
            'no_resep' => 'RSP-ACT-0001',
            'visit_id' => $visit->id,
            'doctor_id' => $andi->id,
            'status' => 'menunggu',
        ]);
        $prescription2 = Prescription::query()->create([
            'no_resep' => 'RSP-ACT-0002',
            'visit_id' => $visit->id,
            'doctor_id' => $andi->id,
            'status' => 'menunggu',
        ]);

        // Dokter lain ditolak 403.
        $this->actingAs($mayaUser)
            ->patch(route('prescriptions.status', $prescription1), ['status' => 'diserahkan'])
            ->assertForbidden();

        // Dokter pemilik dapat menandai diberikan & membatalkan.
        $this->actingAs($andiUser)
            ->patch(route('prescriptions.status', $prescription1), ['status' => 'diserahkan'])
            ->assertRedirect();
        $this->assertSame('diserahkan', $prescription1->fresh()->status);

        $this->actingAs($andiUser)
            ->patch(route('prescriptions.status', $prescription2), ['status' => 'batal'])
            ->assertRedirect();
        $this->assertSame('batal', $prescription2->fresh()->status);
    }

    public function test_dashboard_menghitung_tagihan_berdasarkan_visit_date_bukan_created_at_invoice(): void
    {
        $admin = $this->user('admin@klinik.test');
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Dashboard Date', 'RM-DBD-001', '3171000000008001');

        $yesterdayVisit = Visit::query()->create([
            'no_kunjungan' => 'KUN-DBD-YEST',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->subDay()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_BAYAR,
            'visit_type' => 'umum',
            'check_in_at' => now()->subDay(),
        ]);

        // Invoice dibuat hari ini (created_at = today) untuk kunjungan kemarin.
        Invoice::query()->create([
            'no_invoice' => 'INV-DBD-YEST',
            'visit_id' => $yesterdayVisit->id,
            'patient_id' => $patient->id,
            'subtotal' => 75000,
            'discount' => 0,
            'grand_total' => 75000,
            'paid_amount' => 0,
            'status' => 'belum_bayar',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('paymentSummary', fn (array $summary) => $summary['paid'] === 0 && $summary['unpaid'] === 0);
    }
}
