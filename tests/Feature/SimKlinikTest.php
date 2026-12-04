<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ClinicSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimKlinikTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, ClinicSeeder::class]);
    }

    protected function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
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

    protected function visit(array $overrides = []): Visit
    {
        $patient = $overrides['patient'] ?? $this->patient();
        $doctor = $this->doctor();

        return Visit::query()->create(array_merge([
            'no_kunjungan' => 'KUN-TEST-0001',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_date' => today()->toDateString(),
            'queue_number' => 1,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_DIPANGGIL,
            'visit_type' => 'umum',
            'check_in_at' => now(),
        ], $overrides));
    }

    protected function availableToday(int $quota = 10): void
    {
        DoctorScheduleOverride::query()->updateOrCreate(
            ['doctor_id' => $this->doctor()->id, 'date' => today()->toDateString()],
            [
                'is_available' => true,
                'start_time' => '00:00:00',
                'end_time' => '23:59:00',
                'quota' => $quota,
                'reason' => 'Jadwal pengujian',
            ]
        );
    }

    public function test_login_dan_dashboard_dapat_diakses(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@klinik.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Ringkasan Klinik');
    }

    public function test_tombol_akun_demo_mencakup_semua_peran_dan_mengirim_form(): void
    {
        // Tombol demo hanya tampil bila mode demo aktif (APP_DEMO / APP_ENV=local).
        config(['app.demo' => true]);

        $html = $this->get('/login')->assertOk()->getContent();

        foreach ([
            'admin@klinik.test', 'dokter@klinik.test', 'pendaftaran@klinik.test',
            'kasir@klinik.test', 'perawat@klinik.test',
            'pemilik@klinik.test',
        ] as $email) {
            $this->assertStringContainsString($email, $html);
        }

        // x-data harus membungkus form dan tombol demo; tombol mengirim form.
        $this->assertStringContainsString('x-ref="loginForm"', $html);
        $this->assertStringContainsString('$refs.loginForm.requestSubmit()', $html);
        $this->assertLessThan(
            strpos($html, 'x-ref="loginForm"'),
            strpos($html, 'x-data="{ email:')
        );
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $this->user('kasir@klinik.test')->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'kasir@klinik.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registrasi_publik_dinonaktifkan(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_pasien_baru_mendapat_nomor_rm_otomatis_dan_rbac_ditegakkan(): void
    {
        $response = $this->actingAs($this->user('pendaftaran@klinik.test'))->post('/patients', [
            'name' => 'Pasien Baru',
            'nik' => '3171000000000099',
            'birth_date' => '1992-02-02',
            'gender' => 'P',
            'phone' => '081299999999',
            'allergies' => 'Tidak ada',
        ]);

        $patient = Patient::query()->where('nik', '3171000000000099')->firstOrFail();

        $response->assertRedirect(route('patients.show', $patient));
        $this->assertStringStartsWith('RM-', $patient->no_rm);

        $this->actingAs($this->user('kasir@klinik.test'))
            ->get('/patients/create')
            ->assertForbidden();
    }

    public function test_pendaftaran_membuat_antrean_dan_menolak_kuota_penuh(): void
    {
        $this->availableToday(1);
        $patient = $this->patient();
        $doctor = $this->doctor();

        $payload = [
            'mode' => 'existing',
            'patient_id' => $patient->id,
            'polyclinic_id' => $doctor->polyclinic_id,
            'doctor_id' => $doctor->id,
            'visit_type' => 'umum',
            'complaint' => 'Demam tiga hari',
        ];

        $this->actingAs($this->user('pendaftaran@klinik.test'))
            ->post('/pendaftaran', $payload)
            ->assertRedirect(route('registrations.index'));

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'queue_number' => 1,
            'status' => Visit::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->user('pendaftaran@klinik.test'))
            ->post('/pendaftaran', $payload)
            ->assertSessionHasErrors('doctor_id');

        $this->assertSame(1, Visit::query()->where('patient_id', $patient->id)->count());
    }

    public function test_rekam_medis_final_wajib_alasan_saat_direvisi_dan_menyimpan_snapshot(): void
    {
        $this->availableToday();
        $visit = $this->visit(['status' => Visit::STATUS_PERAWAT]);
        $doctorUser = $this->user('dokter@klinik.test');

        $payload = [
            'subjective' => 'Demam dan batuk',
            'objective' => 'Faring hiperemis',
            'assessment' => 'ISPA viral',
            'plan' => 'Simtomatik dan kontrol',
            'diagnosis' => 'ISPA',
            'icd10_code' => 'J06.9',
            'status' => 'final',
        ];

        $this->actingAs($doctorUser)
            ->put(route('medical-records.update', $visit), $payload)
            ->assertRedirect(route('medical-records.show', $visit));

        $record = $visit->fresh()->medicalRecord;
        $this->assertNotNull($record);
        $this->assertSame('final', $record->status);

        $this->actingAs($doctorUser)
            ->put(route('medical-records.update', $visit), array_merge($payload, ['diagnosis' => 'Bronkitis akut']))
            ->assertSessionHasErrors('reason');

        $this->assertSame('ISPA', $record->fresh()->diagnosis);

        $this->actingAs($doctorUser)
            ->put(route('medical-records.update', $visit), array_merge($payload, [
                'diagnosis' => 'Bronkitis akut',
                'reason' => 'Koreksi setelah evaluasi ulang hasil pemeriksaan.',
            ]))
            ->assertRedirect(route('medical-records.show', $visit));

        $this->assertSame('Bronkitis akut', $record->fresh()->diagnosis);
        $this->assertDatabaseCount('medical_record_revisions', 1);
        $this->assertSame('ISPA', $record->fresh()->revisions()->first()->snapshot['diagnosis']);
    }

    public function test_kasir_membuat_tagihan_dan_mencatat_pembayaran_penuh(): void
    {
        $visit = $this->visit(['status' => Visit::STATUS_DOKTER]);
        $service = Service::query()->where('code', 'TDK-EKG')->firstOrFail();

        $visit->procedures()->create([
            'service_id' => $service->id,
            'performed_by' => $this->user('perawat@klinik.test')->id,
            'qty' => 1,
            'unit_price' => $service->price,
            'subtotal' => $service->price,
        ]);

        $cashier = $this->user('kasir@klinik.test');

        $this->actingAs($cashier)
            ->post(route('cashier.generate', $visit))
            ->assertRedirect();

        $invoice = Invoice::query()->where('visit_id', $visit->id)->firstOrFail();

        $this->assertSame(2, $invoice->items()->count());
        $this->assertSame(150000.0, (float) $invoice->grand_total);

        $this->actingAs($cashier)
            ->post(route('cashier.pay', $invoice), [
                'method' => 'tunai',
                'amount' => $invoice->grand_total,
            ])
            ->assertRedirect(route('cashier.show', $invoice));

        $invoice->refresh();
        $this->assertSame('lunas', $invoice->status);
        $this->assertSame('selesai', $visit->fresh()->status);
        $this->assertSame(150000.0, (float) $invoice->paid_amount);

        $this->actingAs($cashier)
            ->post(route('cashier.pay', $invoice), ['method' => 'tunai', 'amount' => 1000])
            ->assertSessionHas('error');
    }

    public function test_rbac_memblokir_akses_modul_sesuai_peran(): void
    {
        $owner = $this->user('pemilik@klinik.test');
        $cashier = $this->user('kasir@klinik.test');

        $this->actingAs($owner)->get('/patients/create')->assertForbidden();
        $this->actingAs($owner)->get('/rekam-medis')->assertForbidden();
        $this->actingAs($owner)->get('/audit')->assertOk();

        $this->actingAs($cashier)->get('/pengaturan')->assertForbidden();
        $this->actingAs($cashier)->get('/kasir')->assertOk();
    }

    public function test_laporan_menyertakan_kunjungan_hari_ini_dan_dapat_diekspor(): void
    {
        $patient = $this->patient(['name' => 'Pasien Laporan Hari Ini', 'nik' => '3171000000000088']);
        $this->visit(['patient' => $patient, 'no_kunjungan' => 'KUN-TEST-REPORT']);

        $owner = $this->user('pemilik@klinik.test');
        $query = http_build_query(['from' => today()->toDateString(), 'to' => today()->toDateString()]);

        $this->actingAs($owner)->get('/laporan?'.$query)
            ->assertOk()
            ->assertSee('Pasien Laporan Hari Ini');

        $this->actingAs($owner)->get('/laporan/pdf?'.$query)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($owner)->get('/laporan/excel?'.$query)
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_api_token_scope_dan_webhook_integrasi(): void
    {
        $this->getJson('/api/v1/patients')->assertUnauthorized();

        $tokenResponse = $this->postJson('/api/v1/auth/token', [
            'email' => 'admin@klinik.test',
            'password' => 'password',
            'device_name' => 'test-device',
        ])->assertOk();

        $token = $tokenResponse->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/patients')
            ->assertOk();

        $visit = $this->visit(['status' => Visit::STATUS_DOKTER]);
        $prescription = Prescription::query()->create([
            'no_resep' => 'RSP-TEST-0001',
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id,
            'status' => 'menunggu',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/webhooks/integration', [
                'type' => 'apotek',
                'reference' => 'RSP-TEST-0001',
                'status' => 'diserahkan',
            ])
            ->assertOk();

        $this->assertSame('diserahkan', $prescription->fresh()->status);
        $this->assertDatabaseHas('integration_logs', ['direction' => 'inbound', 'status' => 'success']);
    }

    public function test_antrean_dapat_dipanggil_dan_status_diperbarui(): void
    {
        $visit = $this->visit(['status' => Visit::STATUS_MENUNGGU]);

        $this->actingAs($this->user('perawat@klinik.test'))
            ->post(route('queues.call', $visit))
            ->assertRedirect();

        $this->assertSame(Visit::STATUS_DIPANGGIL, $visit->fresh()->status);
        $this->assertNotNull($visit->fresh()->called_at);

        $this->actingAs($this->user('perawat@klinik.test'))
            ->patch(route('queues.status', $visit), ['status' => Visit::STATUS_PERAWAT])
            ->assertRedirect();

        $this->assertSame(Visit::STATUS_PERAWAT, $visit->fresh()->status);
    }

    public function test_panggil_berikutnya_memanggil_antrean_terkecil_pada_poli_terpilih(): void
    {
        $doctor = $this->doctor();
        $polyclinicId = $doctor->polyclinic_id;

        $first = $this->visit([
            'no_kunjungan' => 'KUN-NEXT-0001',
            'queue_number' => 3,
            'status' => Visit::STATUS_MENUNGGU,
            'patient' => $this->patient(['no_rm' => 'RM-900101', 'nik' => '3171000000000101']),
        ]);
        $second = $this->visit([
            'no_kunjungan' => 'KUN-NEXT-0002',
            'queue_number' => 5,
            'status' => Visit::STATUS_MENUNGGU,
            'patient' => $this->patient(['no_rm' => 'RM-900102', 'nik' => '3171000000000102']),
        ]);

        $this->actingAs($this->user('perawat@klinik.test'))
            ->post(route('queues.call-next'), ['polyclinic_id' => $polyclinicId])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Visit::STATUS_DIPANGGIL, $first->fresh()->status);
        $this->assertNotNull($first->fresh()->called_at);
        $this->assertSame(Visit::STATUS_MENUNGGU, $second->fresh()->status);
    }

    public function test_dokter_hanya_melihat_antrean_polinya_dan_pasien_yang_memilihnya(): void
    {
        $myDoctor = $this->doctor();
        $otherDoctor = Doctor::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'dokter2@klinik.test'))
            ->firstOrFail();

        $mine = $this->visit([
            'no_kunjungan' => 'KUN-DOK-SAYA',
            'queue_number' => 11,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_MENUNGGU,
            'doctor_id' => $myDoctor->id,
            'polyclinic_id' => $myDoctor->polyclinic_id,
            'patient' => $this->patient([
                'no_rm' => 'RM-900301', 'nik' => '3171000000000301', 'name' => 'PasienDokterSaya',
            ]),
        ]);

        $otherPatient = $this->visit([
            'no_kunjungan' => 'KUN-DOK-LAIN',
            'queue_number' => 12,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_MENUNGGU,
            'doctor_id' => $otherDoctor->id,
            'polyclinic_id' => $myDoctor->polyclinic_id,
            'patient' => $this->patient([
                'no_rm' => 'RM-900302', 'nik' => '3171000000000302', 'name' => 'PasienDokterLain',
            ]),
        ]);

        $response = $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('queues.index'));

        $response->assertOk()
            ->assertSee('PasienDokterSaya')
            ->assertSee('A-011')
            ->assertDontSee('PasienDokterLain')
            ->assertDontSee('A-012');
    }

    public function test_halaman_antrean_menampilkan_tombol_panggil_per_poli(): void
    {
        $this->visit([
            'no_kunjungan' => 'KUN-POLI-0001',
            'queue_number' => 9,
            'queue_prefix' => 'A',
            'status' => Visit::STATUS_MENUNGGU,
            'patient' => $this->patient(['no_rm' => 'RM-900201', 'nik' => '3171000000000201']),
        ]);

        $this->actingAs($this->user('perawat@klinik.test'))
            ->get(route('queues.index'))
            ->assertOk()
            ->assertSee('Panggil berikutnya per poli')
            ->assertSee('A-009')
            ->assertSee('name="polyclinic_id"', false);
    }

    public function test_panggil_berikutnya_gagal_bila_tidak_ada_antrean_menunggu(): void
    {
        $this->actingAs($this->user('perawat@klinik.test'))
            ->post(route('queues.call-next'), ['polyclinic_id' => $this->doctor()->polyclinic_id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('visits', ['status' => Visit::STATUS_DIPANGGIL, 'no_kunjungan' => 'KUN-NEXT-0001']);
    }

    public function test_lampiran_hasil_penunjang_disimpan_privat_dan_hanya_untuk_pengguna_berwenang(): void
    {
        Storage::fake('local');

        $visit = $this->visit(['status' => Visit::STATUS_DOKTER]);
        $supporting = SupportingRequest::query()->create([
            'no_permintaan' => 'LAB-TEST-0001',
            'visit_id' => $visit->id,
            'doctor_id' => $visit->doctor_id,
            'type' => 'lab',
            'examination_name' => 'Darah Lengkap',
            'status' => 'terverifikasi',
            'result_file' => 'results/hasil-lab.pdf',
        ]);
        Storage::disk('local')->put('results/hasil-lab.pdf', '%PDF-1.4 contoh hasil lab');

        $this->actingAs($this->user('dokter@klinik.test'))
            ->get(route('supporting.attachment', $supporting))
            ->assertOk()
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->actingAs($this->user('kasir@klinik.test'))
            ->get(route('supporting.attachment', $supporting))
            ->assertForbidden();

        $this->app['auth']->forgetGuards();

        $this->get(route('supporting.attachment', $supporting))
            ->assertRedirect(route('login'));
    }

    public function test_pasien_diarsipkan_dapat_dipulihkan_dan_riwayat_tetap_menampilkan_identitas(): void
    {
        $patient = $this->patient(['name' => 'Pasien Arsip']);
        $visit = $this->visit(['patient' => $patient, 'status' => Visit::STATUS_SELESAI]);
        $admin = $this->user('admin@klinik.test');

        $this->actingAs($admin)
            ->delete(route('patients.destroy', $patient))
            ->assertRedirect(route('patients.index'));

        $this->assertSoftDeleted($patient);
        $this->assertNotNull($visit->fresh()->patient);
        $this->assertSame('Pasien Arsip', $visit->fresh()->patient->name);

        $query = http_build_query(['from' => today()->toDateString(), 'to' => today()->toDateString()]);
        $this->actingAs($admin)->get('/laporan?'.$query)
            ->assertOk()
            ->assertSee('Pasien Arsip');

        $this->actingAs($admin)
            ->post(route('patients.restore', $patient->id))
            ->assertRedirect(route('patients.show', $patient));

        $this->assertNotSoftDeleted($patient);
        $this->assertTrue($patient->fresh()->is_active);
    }

    public function test_pasien_diarsipkan_tidak_dapat_didaftarkan_kembali(): void
    {
        $this->availableToday();

        $patient = $this->patient(['name' => 'Pasien Arsip Daftar']);
        $patient->delete();
        $doctor = $this->doctor();

        $this->actingAs($this->user('pendaftaran@klinik.test'))
            ->post('/pendaftaran', [
                'mode' => 'existing',
                'patient_id' => $patient->id,
                'polyclinic_id' => $doctor->polyclinic_id,
                'doctor_id' => $doctor->id,
                'visit_type' => 'umum',
            ])
            ->assertSessionHasErrors('patient_id');

        $this->assertDatabaseCount('visits', 0);
    }

    public function test_halaman_pendaftaran_memberi_peringatan_untuk_pasien_arsip(): void
    {
        $patient = $this->patient(['name' => 'Pasien Arsip Form']);
        $patient->delete();

        $this->actingAs($this->user('pendaftaran@klinik.test'))
            ->get(route('registrations.create', ['patient_id' => $patient->id]))
            ->assertOk()
            ->assertSee('Pasien tidak dapat didaftarkan')
            ->assertSee('Pasien Arsip Form')
            ->assertViewHas('selectedPatient', null);
    }

    public function test_admin_dapat_melengkapi_profil_dokter(): void
    {
        $user = User::query()->create([
            'name' => 'dr. Uji Profil',
            'email' => 'dokter.baru@klinik.test',
            'password' => 'password',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole('dokter');

        $polyclinic = $this->doctor()->polyclinic;

        $this->actingAs($this->user('admin@klinik.test'))
            ->post(route('settings.doctors.store'), [
                'user_id' => $user->id,
                'polyclinic_id' => $polyclinic?->id,
                'specialization' => 'Dokter Umum',
                'sip_number' => 'SIP-TEST-001',
                'str_number' => 'STR-TEST-001',
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.edit', ['tab' => 'dokter']));

        $this->assertDatabaseHas('doctors', [
            'user_id' => $user->id,
            'polyclinic_id' => $polyclinic?->id,
            'sip_number' => 'SIP-TEST-001',
        ]);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'dokter', 'event' => 'created']);
    }

    public function test_perubahan_jadwal_dokter_tercatat_pada_audit(): void
    {
        $doctor = $this->doctor();

        $this->actingAs($this->user('admin@klinik.test'))
            ->post(route('schedules.store'), [
                'doctor_id' => $doctor->id,
                'polyclinic_id' => $doctor->polyclinic_id,
                'day_of_week' => 1,
                'start_time' => '09:00',
                'end_time' => '12:00',
                'quota' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $schedule = DoctorSchedule::query()->latest('id')->firstOrFail();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'jadwal',
            'event' => 'created',
            'subject_id' => $schedule->id,
        ]);
    }

    public function test_display_antrean_memilih_panggilan_terakhir(): void
    {
        $patient = $this->patient();
        $visit = $this->visit(['patient' => $patient, 'status' => Visit::STATUS_DIPANGGIL, 'queue_number' => 1]);
        $latest = $this->visit([
            'patient' => $patient,
            'status' => Visit::STATUS_DIPANGGIL,
            'no_kunjungan' => 'KUN-TEST-0002',
            'queue_number' => 2,
        ]);

        $visit->update(['called_at' => now()->subMinute()]);
        $latest->update(['called_at' => now()]);

        $this->get(route('queues.display'))
            ->assertOk()
            ->assertViewHas('called', fn ($called) => $called?->id === $latest->id);
    }
}
