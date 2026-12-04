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
 * Tes Gelombang 3 (N-7): laporan keuangan lanjutan.
 */
class FinancialReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
        $this->actingAs(User::query()->where('email', 'admin@klinik.test')->firstOrFail());
    }

    protected function doctor(): Doctor
    {
        return Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'dokter@klinik.test'))->firstOrFail();
    }

    protected function patient(string $noRm, string $nik): Patient
    {
        return Patient::query()->create([
            'no_rm' => $noRm, 'nik' => $nik, 'name' => 'Pasien '.$noRm,
            'birth_date' => '1990-01-01', 'gender' => 'L', 'phone' => '081200000001', 'is_active' => true,
        ]);
    }

    protected function visit(Patient $patient, string $no, int $queue): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no, 'patient_id' => $patient->id,
            'polyclinic_id' => $this->doctor()->polyclinic_id, 'doctor_id' => $this->doctor()->id,
            'visit_date' => today()->toDateString(), 'queue_number' => $queue, 'queue_prefix' => 'A',
            'status' => Visit::STATUS_SELESAI, 'visit_type' => 'umum', 'check_in_at' => now(),
        ]);
    }

    protected function invoice(Visit $visit, string $no, float $subtotal, float $discount, float $grandTotal, float $paid, int $createdDaysAgo = 0): Invoice
    {
        $invoice = Invoice::query()->create([
            'no_invoice' => $no, 'visit_id' => $visit->id, 'patient_id' => $visit->patient_id,
            'subtotal' => $subtotal, 'discount' => $discount, 'grand_total' => $grandTotal,
            'paid_amount' => $paid, 'status' => $paid >= $grandTotal ? 'lunas' : 'belum_bayar',
            'created_by' => User::query()->where('email', 'admin@klinik.test')->value('id'),
        ]);

        if ($createdDaysAgo > 0) {
            Invoice::query()->where('id', $invoice->id)->update([
                'created_at' => today()->subDays($createdDaysAgo)->setTime(9, 0),
                'updated_at' => today()->subDays($createdDaysAgo)->setTime(9, 0),
            ]);
        }

        return $invoice->refresh();
    }

    protected function seedFinanceData(): void
    {
        $kasir = User::query()->where('email', 'kasir@klinik.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@klinik.test')->firstOrFail();

        // Tagihan dengan diskon Rp 50.000, lunas lewat 2 pembayaran.
        $visit = $this->visit($this->patient('RM-920001', '3171000000000201'), 'KUN-FIN-0001', 1);
        $invoice = $this->invoice($visit, 'INV-FIN-0001', 200000, 50000, 150000, 150000);

        Payment::query()->create([
            'invoice_id' => $invoice->id, 'no_payment' => 'PAY-FIN-0001', 'method' => 'tunai',
            'amount' => 100000, 'cashier_id' => $kasir->id, 'paid_at' => today()->setTime(9, 30),
        ]);
        Payment::query()->create([
            'invoice_id' => $invoice->id, 'no_payment' => 'PAY-FIN-0002', 'method' => 'transfer',
            'amount' => 50000, 'cashier_id' => $admin->id, 'paid_at' => today()->setTime(14, 15),
        ]);

        // Piutang menua: sisa 60.000 (3 hari), 150.000 (20 hari), 300.000 (40 hari).
        $v2 = $this->visit($this->patient('RM-920002', '3171000000000202'), 'KUN-FIN-0002', 2);
        $this->invoice($v2, 'INV-FIN-0002', 100000, 0, 100000, 40000, 3);

        $v3 = $this->visit($this->patient('RM-920003', '3171000000000203'), 'KUN-FIN-0003', 3);
        $this->invoice($v3, 'INV-FIN-0003', 200000, 0, 200000, 50000, 20);

        $v4 = $this->visit($this->patient('RM-920004', '3171000000000204'), 'KUN-FIN-0004', 4);
        $this->invoice($v4, 'INV-FIN-0004', 300000, 0, 300000, 0, 40);
    }

    protected function financeUrl(): string
    {
        return '/laporan?type=finance&from='.today()->subDays(7)->toDateString().'&to='.today()->toDateString();
    }

    public function test_laporan_finance_menampilkan_kasir_shift_diskon_dan_aging(): void
    {
        $this->seedFinanceData();

        $response = $this->get($this->financeUrl())->assertOk();

        // Per kasir: kasir Rp 100.000 (pagi), admin Rp 50.000 (siang).
        $response->assertSee('Fajar Nugroho')->assertSee('Sahrul Ramadhan');
        // Per shift: pagi Rp 100.000, siang Rp 50.000.
        $response->assertSee('Pagi (00.00–12.00)')->assertSee('Siang (12.00–24.00)');
        // Rekap diskon: satu tagihan diskon Rp 50.000.
        $response->assertSee('INV-FIN-0001')->assertSee('Total diskon');
        // Piutang menua per kelompok umur.
        $response->assertSee('0–7 hari')->assertSee('Rp 60.000')
            ->assertSee('8–30 hari')->assertSee('Rp 150.000')
            ->assertSee('>30 hari')->assertSee('Rp 300.000')
            ->assertSee('Rp 510.000');
    }

    public function test_laporan_finance_kosong_tidak_error(): void
    {
        $this->get($this->financeUrl())
            ->assertOk()
            ->assertSee('Belum ada pembayaran pada periode ini.')
            ->assertSee('Tidak ada diskon pada periode ini.');
    }

    public function test_laporan_finance_pdf_dan_excel_dapat_diunduh(): void
    {
        $this->seedFinanceData();

        $pdf = $this->get('/laporan/pdf?type=finance&from='.today()->subDays(7)->toDateString().'&to='.today()->toDateString());
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $excel = $this->get('/laporan/excel?type=finance&from='.today()->subDays(7)->toDateString().'&to='.today()->toDateString());
        $excel->assertOk();
    }
}
