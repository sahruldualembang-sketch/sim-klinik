<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes Gelombang 2 butir 6 (review SIM-Klinik):
 * - D-2: dashboard per peran — widget keuangan hanya untuk admin/kasir/pemilik.
 * - D-3: definisi "panggilan terakhir" disamakan antara layar TV dan halaman
 *   kontrol antrean — hanya kunjungan berstatus dipanggil.
 */
class DashboardRoleTest extends TestCase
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

    protected function visitFor(Doctor $doctor, Patient $patient, string $no, int $queueNumber, string $status, ?string $calledAt = null): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no,
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => $queueNumber,
            'queue_prefix' => 'A',
            'status' => $status,
            'visit_type' => 'umum',
            'check_in_at' => now()->subHour(),
            'called_at' => $calledAt,
        ]);
    }

    /** Satu tagihan lunas hari ini, supaya widget keuangan punya angka untuk ditampilkan. */
    protected function seedPaidInvoiceToday(Visit $visit, Patient $patient): void
    {
        $invoice = Invoice::query()->create([
            'no_invoice' => 'INV-D2-0001',
            'visit_id' => $visit->id,
            'patient_id' => $patient->id,
            'subtotal' => 150000,
            'discount' => 0,
            'grand_total' => 150000,
            'paid_amount' => 150000,
            'status' => 'lunas',
            'created_by' => $this->user('kasir@klinik.test')->id,
            'paid_at' => now(),
        ]);

        Payment::query()->create([
            'invoice_id' => $invoice->id,
            'no_payment' => 'PAY-D2-0001',
            'method' => 'tunai',
            'amount' => 150000,
            'cashier_id' => $this->user('kasir@klinik.test')->id,
            'paid_at' => now(),
        ]);
    }

    /**
     * Skenario D-3: satu kunjungan berstatus dipanggil (called_at lebih lama)
     * dan satu kunjungan aktif lain berstatus diperiksa_dokter yang called_at-nya
     * LEBIH BARU. "Panggilan terakhir" harus tetap yang berstatus dipanggil.
     */
    protected function seedCalledScenario(): array
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patientCalled = $this->patient('Pasien Dipanggil', 'RM-D2-001', '3171000000000011');
        $patientDoctor = $this->patient('Pasien Diperiksa', 'RM-D2-002', '3171000000000022');

        $called = $this->visitFor(
            $doctor, $patientCalled, 'KUN-D2-0001', 1,
            Visit::STATUS_DIPANGGIL, now()->subMinutes(30)->toDateTimeString()
        );
        $inConsult = $this->visitFor(
            $doctor, $patientDoctor, 'KUN-D2-0002', 2,
            Visit::STATUS_DOKTER, now()->subMinutes(5)->toDateTimeString()
        );

        return compact('called', 'inConsult');
    }

    // ---------------------------------------------------------------- D-2

    public function test_dashboard_dokter_tidak_menampilkan_widget_keuangan(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Tagihan', 'RM-D2-003', '3171000000000033');
        $visit = $this->visitFor($doctor, $patient, 'KUN-D2-0003', 3, Visit::STATUS_SELESAI);
        $this->seedPaidInvoiceToday($visit, $patient);

        $response = $this->actingAs($this->user('dokter@klinik.test'))->get(route('dashboard'));

        $response->assertOk();
        $response->assertDontSee('Pendapatan hari ini');
        $response->assertDontSee('Tagihan lunas');
        $response->assertDontSee('Rp ');
        // Dokter tetap melihat bagian non-keuangan.
        $response->assertSee('Kunjungan hari ini');
        $response->assertSee('Antrean aktif');
        $response->assertSee('Jadwal dokter');
    }

    public function test_dashboard_perawat_dan_pendaftaran_tidak_menampilkan_widget_keuangan(): void
    {
        foreach (['perawat@klinik.test', 'pendaftaran@klinik.test'] as $email) {
            $response = $this->actingAs($this->user($email))->get(route('dashboard'));

            $response->assertOk();
            $response->assertDontSee('Pendapatan hari ini');
            $response->assertDontSee('Tagihan lunas');
            $response->assertDontSee('Rp ');
        }
    }

    public function test_dashboard_kasir_admin_dan_pemilik_menampilkan_widget_keuangan(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Tagihan', 'RM-D2-004', '3171000000000044');
        $visit = $this->visitFor($doctor, $patient, 'KUN-D2-0004', 4, Visit::STATUS_SELESAI);
        $this->seedPaidInvoiceToday($visit, $patient);

        foreach (['kasir@klinik.test', 'admin@klinik.test', 'pemilik@klinik.test'] as $email) {
            $response = $this->actingAs($this->user($email))->get(route('dashboard'));

            $response->assertOk();
            $response->assertSee('Pendapatan hari ini');
            $response->assertSee('Tagihan lunas');
            // Ada angka keuangan nyata (tagihan lunas 1 dari 1).
            $response->assertSee('1 / 1');
        }
    }

    // ---------------------------------------------------------------- D-3

    public function test_tv_display_menampilkan_kunjungan_berstatus_dipanggil_bukan_yang_sedang_diperiksa(): void
    {
        ['called' => $called, 'inConsult' => $inConsult] = $this->seedCalledScenario();

        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertViewHas('called', fn ($visit) => $visit->id === $called->id);
        // Blok "belum ada pasien dipanggil" selalu ada di DOM (layar tidak
        // reload, jadi tampilan diperbarui di tempat) tetapi disembunyikan.
        $response->assertSee('id="called-card" data-visible="1"', false);
        $response->assertSee('id="called-empty" data-visible="0"', false);
        $response->assertSee($called->queue_code);
        // Kunjungan yang sedang diperiksa dokter tetap ada di daftar antrean,
        // tapi bukan yang tampil sebagai panggilan terakhir.
        $response->assertSee($inConsult->queue_code);
    }

    public function test_tv_display_tanpa_kunjungan_dipanggil_menampilkan_pesan_belum_ada(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Diperiksa Saja', 'RM-D2-005', '3171000000000055');
        $this->visitFor(
            $doctor, $patient, 'KUN-D2-0005', 5,
            Visit::STATUS_DOKTER, now()->subMinutes(5)->toDateTimeString()
        );

        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertViewHas('called', null);
        $response->assertSee('id="called-empty" data-visible="1"', false);
        $response->assertSee('id="called-card" data-visible="0"', false);
    }

    public function test_halaman_kontrol_antrean_latest_call_mengikuti_aturan_yang_sama(): void
    {
        ['called' => $called] = $this->seedCalledScenario();

        $response = $this->actingAs($this->user('admin@klinik.test'))->get(route('queues.index'));

        $response->assertOk();
        $response->assertViewHas('latestCall', fn ($visit) => $visit->id === $called->id);
        $response->assertSee('Panggilan terakhir');
    }

    public function test_role_keuangan_dan_laboratorium_memiliki_hak_akses_sesuai_tugas(): void
    {
        $keuanganUser = $this->user('keuangan@klinik.test');
        $labUser = $this->user('laboratorium@klinik.test');

        // Keuangan melihat ringkasan keuangan di dashboard & bisa membuka laporan/kasir (view), tetapi tidak bisa bayar/verifikasi lab.
        $this->actingAs($keuanganUser)->get(route('dashboard'))->assertOk()->assertSee('Pendapatan hari ini');
        $this->actingAs($keuanganUser)->get(route('reports.index'))->assertOk();
        $this->actingAs($keuanganUser)->get(route('cashier.index'))->assertOk();
        $this->assertFalse($keuanganUser->can('invoices.pay'));

        // Laboratorium bisa akses penunjang & verifikasi hasil, tetapi tidak melihat angka keuangan / laporan.
        $this->actingAs($labUser)->get(route('supporting.index'))->assertOk();
        $this->assertTrue($labUser->can('supporting.verify'));
        $this->actingAs($labUser)->get(route('dashboard'))->assertOk()->assertDontSee('Pendapatan hari ini');
        $this->actingAs($labUser)->get(route('reports.index'))->assertForbidden();
    }
}
