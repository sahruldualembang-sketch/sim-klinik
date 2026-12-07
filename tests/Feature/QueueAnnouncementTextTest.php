<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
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
 * Teks pengumuman antrean bisa diubah dari halaman Pengaturan.
 *
 * Permintaan user 2026-12-05: "saya maunya kata itu bisa di custom,
 * sempat nanti ada perubahan kata" — jadi kalimat TTS tidak boleh
 * hardcode di view.
 */
class QueueAnnouncementTextTest extends TestCase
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

    protected function settings(): ClinicSetting
    {
        return ClinicSetting::query()->firstOrFail();
    }

    /**
     * Simpan pengaturan lalu buang cache, meniru request HTTP baru.
     */
    protected function setSettings(array $data): ClinicSetting
    {
        $row = $this->settings();
        $row->update($data);
        \App\Support\SettingCache::forget();

        return $row->refresh();
    }

    public function test_helper_mengganti_placeholder_dengan_data_antrean(): void
    {
        $this->setSettings([
            'announce_template' => 'Nomor antrean {nomor}, silakan menuju {poli}.',
            'announce_doctor' => false,
        ]);

        $this->assertSame(
            'Nomor antrean B-003, silakan menuju Poli Gigi.',
            announce_text('B-003', 'Poli Gigi', 'dr. Sari'),
        );
    }

    public function test_helper_memakai_fallback_bila_poli_kosong(): void
    {
        $this->setSettings([
            'announce_template' => 'Nomor antrean {nomor}, silakan menuju {poli}.',
            'announce_doctor' => false,
        ]);

        $this->assertSame(
            'Nomor antrean A-012, silakan menuju loket pendaftaran.',
            announce_text('A-012', null, null),
        );
    }

    public function test_nama_dokter_hanya_disebut_bila_diaktifkan(): void
    {
        $template = 'Nomor antrean {nomor}, silakan menuju {poli}, {dokter}.';

        $this->setSettings(['announce_template' => $template, 'announce_doctor' => false]);
        $this->assertSame(
            'Nomor antrean B-003, silakan menuju Poli Gigi.',
            announce_text('B-003', 'Poli Gigi', 'dr. Sari'),
        );

        $this->setSettings(['announce_doctor' => true]);
        $this->assertSame(
            'Nomor antrean B-003, silakan menuju Poli Gigi, dr. Sari.',
            announce_text('B-003', 'Poli Gigi', 'dr. Sari'),
        );
    }

    public function test_teks_kustom_dari_pengaturan_dipakai_layar_antrean(): void
    {
        $this->setSettings([
            'announce_template' => 'Panggilan, nomor {nomor} silakan ke {poli}.',
            'announce_test_text' => 'Kalimat uji khusus klinik ini.',
            'announce_doctor' => false,
        ]);

        $doctor = Doctor::query()->whereHas(
            'user', fn ($q) => $q->where('email', 'dokter@klinik.test')
        )->firstOrFail();

        $patient = Patient::query()->create([
            'no_rm' => 'RM-T-001', 'nik' => '3171000000000123', 'name' => 'Pasien Teks',
            'birth_date' => '1990-01-01', 'gender' => 'L',
            'phone' => '081200000092', 'is_active' => true,
        ]);

        Visit::query()->create([
            'no_kunjungan' => 'KUN-T-0001',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 3,
            'queue_prefix' => 'B',
            'status' => Visit::STATUS_DIPANGGIL,
            'visit_type' => 'umum',
            'check_in_at' => now()->subHour(),
            'called_at' => now()->subMinute(),
        ]);

        $response = $this->get(route('queues.display'));

        $response->assertOk();
        // Kalimat final dirakit server memakai template dari Pengaturan.
        // Layar TV tidak lagi memuatnya (layar tidak memutar suara), jadi
        // yang diperiksa adalah service yang benar-benar dipakai untuk audio.
        $this->assertSame(
            'Panggilan, nomor B-003 silakan ke '.$doctor->polyclinic->name.'.',
            announce_text('B-003', $doctor->polyclinic->name, $doctor->user->name),
        );
        $this->assertSame('Kalimat uji khusus klinik ini.', app(\App\Services\AnnouncementService::class)->testText());
        // Teks lama tidak boleh tersisa.
        $response->assertDontSee('silakan masuk ke', false);
    }

    public function test_admin_bisa_menyimpan_teks_pengumuman(): void
    {
        $this->actingAs($this->admin())->put(route('settings.update'), [
            'name' => 'Klinik Uji',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
            'announce_template' => 'Nomor {nomor} harap menuju {poli}.',
            'announce_test_text' => 'Tes kustom.',
            'announce_doctor' => '1',
        ])->assertRedirect();

        $settings = $this->settings()->refresh();

        $this->assertSame('Nomor {nomor} harap menuju {poli}.', $settings->announce_template);
        $this->assertSame('Tes kustom.', $settings->announce_test_text);
        $this->assertTrue($settings->announce_doctor);
    }

    public function test_centang_dokter_bisa_dimatikan_lagi(): void
    {
        $this->setSettings(['announce_doctor' => true]);

        // Checkbox yang tidak dicentang tidak dikirim browser; nilainya harus
        // tetap bisa berubah menjadi false.
        $this->actingAs($this->admin())->put(route('settings.update'), [
            'name' => 'Klinik Uji',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect();

        $this->assertFalse($this->settings()->refresh()->announce_doctor);
    }

    public function test_halaman_pengaturan_menampilkan_kolom_teks_pengumuman(): void
    {
        $response = $this->actingAs($this->admin())->get(route('settings.edit'));

        $response->assertOk();
        $response->assertSee('Teks pengumuman antrean', false);
        $response->assertSee('name="announce_template"', false);
        $response->assertSee('name="announce_test_text"', false);
        $response->assertSee('name="announce_doctor"', false);
    }

    public function test_kontrol_suara_ada_di_pengaturan_bukan_di_layar_antrean(): void
    {
        // Permintaan user 2026-12-05 & 2026-12-07: semua kontrol suara hanya
        // di Pengaturan; layar antrean bersih total dari tombol suara.
        $settingsPage = $this->actingAs($this->admin())->get(route('settings.edit'));

        $settingsPage->assertOk();
        $settingsPage->assertSee('Suara pengumuman', false);
        $settingsPage->assertSee('Uji Suara', false);
        $settingsPage->assertSee('announce-test-form', false);
        $settingsPage->assertSee('announce-toggle-form', false);
        // Tombol sakelar menyesuaikan status saat ini (default: aktif).
        $settingsPage->assertSee('Matikan Suara', false);
        $settingsPage->assertSee('Suara aktif', false);
        // Tidak lagi berupa checkbox di form profil.
        $settingsPage->assertDontSee('name="announce_sound_enabled"', false);

        // Layar antrean bersih dari tombol.
        $display = $this->get(route('queues.display'));
        $display->assertOk();
        $display->assertDontSee('Aktifkan Suara');
        $display->assertDontSee('Uji Suara');
        $display->assertDontSee('audio-unlock', false);
    }

    public function test_status_suara_hanya_berubah_lewat_tombol_khusus(): void
    {
        $this->setSettings(['announce_sound_enabled' => true]);

        // Menyimpan form profil tidak boleh menyentuh sakelar suara.
        $this->actingAs($this->admin())->put(route('settings.update'), [
            'name' => 'Klinik Uji',
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
        ])->assertRedirect();

        $this->assertTrue($this->settings()->refresh()->announce_sound_enabled);

        // Tombol khusus yang mengubahnya.
        $this->actingAs($this->admin())
            ->post(route('settings.announce.toggle'))
            ->assertRedirect();

        $this->assertFalse($this->settings()->refresh()->announce_sound_enabled);
    }
}
