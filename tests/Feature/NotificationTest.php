<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\NotificationService;
use Database\Seeders\ClinicMasterSeeder;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * Tes Gelombang 3 (N-8): notifikasi pasien.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class, ClinicMasterSeeder::class]);
    }

    protected function doctor(): Doctor
    {
        return Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'dokter@klinik.test'))->firstOrFail();
    }

    protected function patient(array $overrides = []): Patient
    {
        return Patient::query()->create(array_merge([
            'no_rm' => 'RM-900001',
            'nik' => '3171000000000001',
            'name' => 'Pasien Uji',
            'birth_date' => '1990-01-01',
            'gender' => 'L',
            'phone' => '081200000001',
            'is_active' => true,
        ], $overrides));
    }

    protected function visit(Patient $patient, string $no, int $queue = 1): Visit
    {
        return Visit::query()->create([
            'no_kunjungan' => $no,
            'patient_id' => $patient->id,
            'polyclinic_id' => $this->doctor()->polyclinic_id,
            'doctor_id' => $this->doctor()->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => $queue,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DIPANGGIL,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ]);
    }

    protected function record(Patient $patient, Visit $visit, string $followUpDate): MedicalRecord
    {
        return MedicalRecord::query()->create([
            'visit_id' => $visit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $this->doctor()->id,
            'diagnosis' => 'ISPA',
            'follow_up_date' => $followUpDate,
            'status' => 'final',
        ]);
    }

    public function test_send_channel_log_mencatat_pesan_dan_mengembalikan_true(): void
    {
        Log::spy();

        $result = app(NotificationService::class)->send('081200000001', 'Pesan tes kontrol');

        $this->assertTrue($result);
        Log::shouldHaveReceived('info')->withArgs(function ($message, $context) {
            return $message === 'Pesan tes kontrol'
                && ($context['phone'] ?? null) === '081200000001'
                && ($context['channel'] ?? null) === 'log';
        });
    }

    public function test_notify_control_reminder_mengirim_ke_nomor_hp_pasien(): void
    {
        Log::spy();

        $patient = $this->patient();
        $record = $this->record($patient, $this->visit($patient, 'KUN-NOTIF-0001'), today()->addDay()->toDateString());

        $result = app(NotificationService::class)->notifyControlReminder($record);

        $this->assertTrue($result);
        Log::shouldHaveReceived('info')->withArgs(function ($message) {
            return str_contains($message, 'kontrol') && str_contains($message, 'besok');
        });
    }

    public function test_notify_control_reminder_gagal_bila_pasien_tanpa_nomor_hp(): void
    {
        $patient = $this->patient(['no_rm' => 'RM-900002', 'nik' => '3171000000000002', 'phone' => null]);
        $record = $this->record($patient, $this->visit($patient, 'KUN-NOTIF-0002', 2), today()->addDay()->toDateString());

        $this->assertFalse(app(NotificationService::class)->notifyControlReminder($record));
    }

    public function test_notify_patient_called_memuat_nomor_antrean(): void
    {
        Log::spy();

        $patient = $this->patient();
        $visit = $this->visit($patient, 'KUN-NOTIF-0003', 3);

        $result = app(NotificationService::class)->notifyPatientCalled($visit);

        $this->assertTrue($result);
        Log::shouldHaveReceived('info')->withArgs(function ($message) use ($visit) {
            return str_contains($message, $visit->queue_code) && str_contains($message, 'dipanggil');
        });
    }

    public function test_webhook_tanpa_url_gagal_tanpa_exception(): void
    {
        config(['notifications.channel' => 'whatsapp_webhook', 'notifications.whatsapp.webhook_url' => '']);

        $this->assertFalse(app(NotificationService::class)->send('081200000001', 'Pesan tes'));
    }

    public function test_webhook_gagal_http_mengembalikan_false(): void
    {
        config(['notifications.channel' => 'whatsapp_webhook', 'notifications.whatsapp.webhook_url' => 'https://wa.example/send']);
        Http::fake(['*' => Http::response(null, 500)]);

        $this->assertFalse(app(NotificationService::class)->send('081200000001', 'Pesan tes'));
    }

    public function test_command_hanya_mengirim_pengingat_kontrol_besok(): void
    {
        Log::spy();

        $tomorrow = today()->addDay()->toDateString();
        $p1 = $this->patient();
        $this->record($p1, $this->visit($p1, 'KUN-NOTIF-0011', 11), $tomorrow);

        $p2 = $this->patient(['no_rm' => 'RM-900012', 'nik' => '3171000000000012', 'phone' => '081200000012']);
        $this->record($p2, $this->visit($p2, 'KUN-NOTIF-0012', 12), today()->toDateString());

        $p3 = $this->patient(['no_rm' => 'RM-900013', 'nik' => '3171000000000013', 'phone' => '081200000013']);
        $this->record($p3, $this->visit($p3, 'KUN-NOTIF-0013', 13), today()->addDays(2)->toDateString());

        $this->artisan('notify:control-reminders')
            ->expectsOutputToContain('terkirim 1, gagal 0, total 1')
            ->assertExitCode(0);

        Log::shouldHaveReceived('info')->once();
    }

    public function test_command_menghitung_gagal_bila_pasien_tanpa_nomor_hp(): void
    {
        $patient = $this->patient(['phone' => null]);
        $this->record($patient, $this->visit($patient, 'KUN-NOTIF-0021', 21), today()->addDay()->toDateString());

        $this->artisan('notify:control-reminders')
            ->expectsOutputToContain('terkirim 0, gagal 1, total 1')
            ->assertExitCode(1);
    }
}
