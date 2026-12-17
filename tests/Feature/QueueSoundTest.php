<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Support\SettingCache;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Suara pengumuman antrean (permintaan user 2026-12-07).
 *
 * Keputusan arsitektur:
 * - Layar TV TIDAK memutar suara lagi. Browser memblokir audio tanpa klik
 *   pengguna (autoplay policy), dan layar TV tidak pernah diklik siapa pun,
 *   sehingga pengumuman tidak akan pernah berbunyi.
 * - Suara diputar oleh server lewat scripts/announce-queue.sh. Admin menekan
 *   tombol -> suara berbunyi saat itu juga, tanpa menunggu polling.
 * - Sakelar aktif/nonaktif ada di Pengaturan dan berlaku untuk pemanggilan
 *   antrean. Tombol Uji Suara tetap berbunyi walau sakelar dimatikan, karena
 *   menekan tombol uji adalah permintaan eksplisit.
 */
class QueueSoundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    protected function admin(): User
    {
        return User::query()->where('email', 'admin@klinik.test')->firstOrFail();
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

    protected function setSoundEnabled(bool $enabled): void
    {
        ClinicSetting::query()->firstOrFail()->update(['announce_sound_enabled' => $enabled]);
        SettingCache::forget();
    }

    public function test_layar_tv_memiliki_suara_browser_tanpa_tombol_tambahan(): void
    {
        $response = $this->get(route('queues.display'));

        $response->assertOk();

        // Tidak ada tombol tambahan terkait suara di layar (kontrol lewat Pengaturan Klinik).
        $response->assertDontSee('Aktifkan Suara');
        $response->assertDontSee('Uji Suara');
        $response->assertDontSee('audio-unlock', false);
        $response->assertDontSee('sound-toggle', false);
        $response->assertDontSee('sound-test', false);

        // Suara browser tersedia dan mengikuti data dari Pengaturan Klinik.
        $response->assertSee('simKlinikAnnounce', false);
        $response->assertSee('speechSynthesis', false);
        $response->assertSee('announce_sound_enabled', false);
    }

    public function test_layar_tv_tetap_memperbarui_tampilan_tanpa_reload(): void
    {
        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertDontSee('location.reload', false);
        $response->assertSee('refreshData', false);
        $response->assertSee('setInterval(refreshData', false);
        $response->assertSee('Layar diperbarui otomatis setiap beberapa detik');
    }

    public function test_memanggil_antrean_berikutnya_memutar_pengumuman(): void
    {
        Process::fake();

        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Panggil', 'RM-S-020', '3171000000000201');
        $this->visitFor($doctor, $patient, 'KUN-S-0020', 1, Visit::STATUS_MENUNGGU);

        $this->actingAs($this->admin())
            ->post(route('queues.call-next'))
            ->assertRedirect()
            ->assertSessionHas('announce_browser_text');

        Process::assertRan(function ($process) {
            $command = is_array($process->command) ? implode(' ', $process->command) : $process->command;

            return str_contains($command, 'announce-queue.sh')
                && str_contains($command, 'Nomor antrean');
        });
    }

    public function test_pengumuman_tidak_diputar_bila_suara_dinonaktifkan(): void
    {
        Process::fake();
        $this->setSoundEnabled(false);

        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Senyap', 'RM-S-021', '3171000000000202');
        $this->visitFor($doctor, $patient, 'KUN-S-0021', 1, Visit::STATUS_MENUNGGU);

        $this->actingAs($this->admin())
            ->post(route('queues.call-next'))
            ->assertRedirect()
            ->assertSessionMissing('announce_browser_text');

        // Antrean tetap terpanggil, hanya suaranya yang tidak diputar.
        $this->assertDatabaseHas('visits', [
            'no_kunjungan' => 'KUN-S-0021',
            'status' => Visit::STATUS_DIPANGGIL,
        ]);

        Process::assertNothingRan();
    }

    public function test_memanggil_ulang_lewat_perubahan_status_juga_memutar_pengumuman(): void
    {
        Process::fake();

        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Ulang', 'RM-S-022', '3171000000000203');
        $visit = $this->visitFor($doctor, $patient, 'KUN-S-0022', 1, Visit::STATUS_MENUNGGU);

        $this->actingAs($this->admin())
            ->patch(route('queues.status', $visit), ['status' => Visit::STATUS_DIPANGGIL])
            ->assertRedirect();

        Process::assertRan(fn ($process) => str_contains(
            is_array($process->command) ? implode(' ', $process->command) : $process->command,
            'announce-queue.sh'
        ));
    }

    public function test_uji_suara_langsung_diputar_server(): void
    {
        Process::fake();

        $this->actingAs($this->admin())
            ->post(route('settings.announce.test'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Process::assertRan(function ($process) {
            $command = is_array($process->command) ? implode(' ', $process->command) : $process->command;

            return str_contains($command, 'announce-queue.sh')
                && str_contains($command, 'Uji suara pengumuman antrean');
        });

        // Waktu uji dicatat untuk ditampilkan di Pengaturan.
        $this->assertNotNull(ClinicSetting::query()->firstOrFail()->announce_test_sent_at);
    }

    public function test_uji_suara_tetap_berbunyi_walau_suara_dinonaktifkan(): void
    {
        Process::fake();
        $this->setSoundEnabled(false);

        $this->actingAs($this->admin())
            ->post(route('settings.announce.test'))
            ->assertRedirect();

        Process::assertRan(fn ($process) => str_contains(
            is_array($process->command) ? implode(' ', $process->command) : $process->command,
            'announce-queue.sh'
        ));
    }

    public function test_sakelar_suara_bisa_dimatikan_dan_dinyalakan_dari_pengaturan(): void
    {
        $this->setSoundEnabled(true);

        $this->actingAs($this->admin())
            ->post(route('settings.announce.toggle'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse(ClinicSetting::query()->firstOrFail()->announce_sound_enabled);

        $this->actingAs($this->admin())
            ->post(route('settings.announce.toggle'))
            ->assertRedirect();

        $this->assertTrue(ClinicSetting::query()->firstOrFail()->announce_sound_enabled);
    }

    public function test_hanya_admin_yang_boleh_mengubah_suara(): void
    {
        // Dokter tidak punya izin settings.manage.
        $dokter = User::query()->where('email', 'dokter@klinik.test')->firstOrFail();

        $this->actingAs($dokter)
            ->post(route('settings.announce.toggle'))
            ->assertForbidden();

        $this->actingAs($dokter)
            ->post(route('settings.announce.test'))
            ->assertForbidden();
    }

    public function test_menyimpan_profil_tidak_mematikan_suara(): void
    {
        // Dulu announce_sound_enabled ikut di form profil. Kalau checkbox-nya
        // tidak terkirim, menyimpan profil diam-diam mematikan suara.
        $this->setSoundEnabled(true);

        $this->actingAs($this->admin())->put(route('settings.update'), [
            'name' => 'Klinik Uji',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect();

        $this->assertTrue(ClinicSetting::query()->firstOrFail()->announce_sound_enabled);
    }

    public function test_endpoint_data_layar_mengirim_daftar_antrean_per_poli(): void
    {
        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Data', 'RM-S-010', '3171000000000111');
        $called = $this->visitFor(
            $doctor, $patient, 'KUN-S-0010', 1,
            Visit::STATUS_DIPANGGIL, now()->subMinutes(2)->toDateTimeString()
        );
        $this->visitFor($doctor, $patient, 'KUN-S-0011', 2, Visit::STATUS_MENUNGGU);

        $response = $this->getJson(route('queues.display.data'));

        $response->assertOk();
        $response->assertJsonPath('called.id', $called->id);
        $response->assertJsonPath('called.code', $called->queue_code);
        $response->assertJsonPath('stats.total', 2);
        $response->assertJsonPath('stats.waiting', 1);

        $groups = $response->json('groups');
        $this->assertNotEmpty($groups);
        $this->assertSame($doctor->polyclinic->name, $groups[0]['poly']);
        $this->assertSame(2, $groups[0]['count']);
        $this->assertContains($called->queue_code, $groups[0]['codes']);

        // Endpoint layar mengirim status suara & kalimat pengumuman dari Pengaturan Klinik.
        $response->assertJsonPath('announce_sound_enabled', true);
        $this->assertNotEmpty($response->json('called.announcement'));
        $response->assertJsonMissingPath('announce_test_token');
    }

    public function test_endpoint_data_layar_tanpa_antrean_mengirim_daftar_kosong(): void
    {
        $response = $this->getJson(route('queues.display.data'));

        $response->assertOk();
        $response->assertJsonPath('called', null);
        $response->assertJsonPath('groups', []);
        $response->assertJsonPath('stats.total', 0);
    }

    public function test_layar_tv_menyematkan_nomor_yang_dipanggil(): void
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
        $response->assertSee('called_at', false);
        $response->assertSee('let called =', false);
    }

    public function test_layar_tv_tanpa_panggilan_menampilkan_keadaan_kosong(): void
    {
        $response = $this->get(route('queues.display'));

        $response->assertOk();
        $response->assertSee('Belum ada pasien dipanggil');
        $response->assertSee('let called = null', false);
    }

    public function test_halaman_kontrol_antrean_memiliki_bunyi_saat_memanggil(): void
    {
        $response = $this->actingAs($this->admin())->get(route('queues.index'));

        $response->assertOk();
        $response->assertSee('Bunyi singkat saat operator menekan tombol Panggil', false);
        $response->assertSee('form[action*="/panggil"]', false);
    }

    /**
     * Bug yang pernah terjadi: mesin suara tidak terpasang di komputer lain,
     * sintesis gagal di latar belakang, tetapi speak() tetap melapor true
     * sehingga Pengaturan menampilkan "diputar" tanpa ada suara sama sekali.
     */
    public function test_uji_suara_tetap_berjalan_lewat_browser_bila_mesin_suara_server_belum_terpasang(): void
    {
        Process::fake([
            // Pemeriksaan kesiapan gagal...
            '*--check*' => Process::result(
                errorOutput: 'Mesin suara Piper belum terpasang di /home/x/.local/share/piper-sim-klinik/piper/piper',
                exitCode: 1,
            ),
            // ...sehingga skrip pemutaran tidak boleh dipanggil sama sekali.
            '*' => Process::result(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('settings.announce.test'))
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('announce_browser_text');

        Process::assertNotRan(fn ($process) => str_contains(
            is_array($process->command) ? implode(' ', $process->command) : $process->command,
            'Uji suara pengumuman antrean'
        ));
    }

    /**
     * Saat mesin suara belum terpasang, panggilan antrean tetap harus jalan.
     * Suara gagal tidak boleh menggagalkan pelayanan pasien.
     */
    public function test_panggilan_antrean_tetap_berjalan_walau_suara_gagal(): void
    {
        Process::fake([
            '*--check*' => Process::result(errorOutput: 'piper belum terpasang', exitCode: 1),
            '*' => Process::result(),
        ]);

        $doctor = $this->doctorFor('dokter@klinik.test');
        $patient = $this->patient('Pasien Tetap Jalan', 'RM-S-030', '3171000000000231');
        $visit = $this->visitFor($doctor, $patient, 'KUN-S-0030', 1, Visit::STATUS_MENUNGGU);

        $this->actingAs($this->admin())
            ->post(route('queues.call-next'))
            ->assertRedirect();

        $this->assertDatabaseHas('visits', [
            'id' => $visit->id,
            'status' => Visit::STATUS_DIPANGGIL,
        ]);
    }
}
