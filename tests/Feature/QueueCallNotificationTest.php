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
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Tes integrasi (induk): hook notifikasi "pasien dipanggil" di QueueController.
 * Notifikasi dikirim lewat channel log saat antrean dipanggil, dan kegagalan
 * notifikasi tidak boleh menggagalkan pemanggilan.
 */
class QueueCallNotificationTest extends TestCase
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

    protected function doctor(): Doctor
    {
        return Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'dokter@klinik.test'))->firstOrFail();
    }

    protected function visitWithPhone(string $phone = '081200000001', string $status = Visit::STATUS_MENUNGGU): Visit
    {
        $patient = Patient::query()->create([
            'no_rm' => 'RM-900001',
            'nik' => '3171000000000001',
            'name' => 'Pasien Uji',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'phone' => $phone,
            'is_active' => true,
        ]);

        return Visit::query()->create([
            'no_kunjungan' => 'KJG-900001',
            'patient_id' => $patient->id,
            'polyclinic_id' => $this->doctor()->polyclinic_id,
            'doctor_id' => $this->doctor()->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => $status,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    public function test_memanggil_antrean_mengirim_notifikasi_ke_pasien(): void
    {
        Log::spy();

        $visit = $this->visitWithPhone();

        $this->actingAs($this->user('admin@klinik.test'))
            ->post(route('queues.call', $visit))
            ->assertRedirect();

        $this->assertSame(Visit::STATUS_DIPANGGIL, $visit->fresh()->status);
        Log::shouldHaveReceived('info')
            ->withArgs(fn ($message) => str_contains($message, 'A-001') && str_contains($message, 'dipanggil'));
    }

    public function test_panggil_berikutnya_mengirim_notifikasi_ke_pasien(): void
    {
        Log::spy();

        $visit = $this->visitWithPhone();

        $this->actingAs($this->user('admin@klinik.test'))
            ->post(route('queues.call-next'), ['polyclinic_id' => $visit->polyclinic_id])
            ->assertRedirect();

        $this->assertSame(Visit::STATUS_DIPANGGIL, $visit->fresh()->status);
        Log::shouldHaveReceived('info')
            ->withArgs(fn ($message) => str_contains($message, 'A-001') && str_contains($message, 'dipanggil'));
    }

    public function test_pemanggilan_tetap_berhasil_bila_pasien_tanpa_nomor_hp(): void
    {
        Log::spy();

        $visit = $this->visitWithPhone('');
        $visit->patient->update(['phone' => null]);

        $this->actingAs($this->user('admin@klinik.test'))
            ->post(route('queues.call', $visit))
            ->assertRedirect();

        $this->assertSame(Visit::STATUS_DIPANGGIL, $visit->fresh()->status);
    }
}
