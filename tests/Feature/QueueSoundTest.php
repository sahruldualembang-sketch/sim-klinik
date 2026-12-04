<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes suara layar antrean (permintaan user 2026-12-04):
 * - Layar TV (/antrean/display) me-render kontrol suara (Aktifkan Suara,
 *   Uji Suara) dan logika pengumuman: hanya saat nomor berganti (dedup
 *   localStorage), voice Bahasa Indonesia saja, fallback beep.
 * - Halaman kontrol antrean punya bunyi singkat saat operator memanggil.
 */
class QueueSoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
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
            'phone' => '081200000091',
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

    public function test_layar_tv_menampilkan_kontrol_suara(): void
    {
        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertSee('Aktifkan Suara');
        $response->assertSee('Uji Suara');
        $response->assertSee('sound-toggle');
        $response->assertSee('sound-test');
        // Logika pengumuman: dedup via localStorage + voice id-ID + beep.
        $response->assertSee('simKlinikSound', false);
        $response->assertSee('simKlinikLastAnnounced', false);
        $response->assertSee('speechSynthesis', false);
        $response->assertSee("u.lang = 'id-ID'", false);
        $response->assertSee('checkAndAnnounce', false);
        // Refresh otomatis 20 detik dan tampilan tetap seperti sebelumnya.
        $response->assertSee('20000', false);
        $response->assertSee('Layar diperbarui otomatis setiap 20 detik');
    }

    public function test_layar_tv_menyematkan_data_nomor_yang_dipanggil_untuk_pengumuman(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Suara', 'RM-S-001', '3171000000000091');
        $called = $this->visitFor(
            $doctor, $patient, 'KUN-S-0001', 1,
            Visit::STATUS_DIPANGGIL, now()->subMinutes(2)->toDateTimeString()
        );

        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertSee($called->queue_code);
        // Data JSON yang dibaca JavaScript pengumuman (id + called_at).
        $response->assertSee('called_at', false);
        $response->assertSee('currentKey', false);
        $response->assertSee('Nomor antrean ', false);
    }

    public function test_layar_tv_tanpa_panggilan_tetap_menampilkan_kontrol_suara(): void
    {
        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertSee('Aktifkan Suara');
        $response->assertSee('Belum ada pasien dipanggil');
        $response->assertSee('const called = null', false);
    }

    public function test_halaman_kontrol_antrean_memiliki_bunyi_saat_memanggil(): void
    {
        $response = $this->actingAs(User::query()->where('email', 'admin@klinik.test')->firstOrFail())
            ->get(route('queues.index'));

        $response->assertOk();
        $response->assertSee('Bunyi singkat saat operator menekan tombol Panggil', false);
        $response->assertSee('form[action*="/panggil"]', false);
    }
}
