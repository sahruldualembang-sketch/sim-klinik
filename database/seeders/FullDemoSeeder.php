<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorScheduleOverride;
use App\Models\IntegrationConfig;
use App\Models\IntegrationLog;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use App\Services\DocumentNumberService;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsClinicalContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data dummy lengkap untuk seluruh modul SIM-Klinik.
 *
 * Berbeda dari DemoDataSeeder yang mengisi sekali saat instalasi, seeder ini
 * dirancang untuk ditambahkan ke database yang SUDAH berisi data:
 *
 *  - Additive: tidak pernah menghapus atau menimpa data yang ada.
 *  - Idempoten: setiap bagian memeriksa penanda sendiri, jadi aman
 *    dijalankan berulang tanpa menggandakan baris.
 *
 * Yang diisi:
 *  1. Pasien tambahan (variasi alergi, golongan darah, kota, penanggung jawab)
 *  2. Antrean HARI INI di semua poli dengan seluruh status alur pelayanan,
 *     supaya dashboard, layar antrean, RME, farmasi, penunjang, dan kasir
 *     langsung bisa didemokan tanpa menunggu input manual.
 *  3. Hari-hari kosong pada 60 hari terakhir (mis. setelah data demo lama
 *     berhenti di suatu tanggal, laporan jadi bolong).
 *  4. Reservasi online untuk beberapa hari ke depan.
 *  5. Penunjang (lab & radiologi) dengan semua status.
 *  6. Resep dengan semua status, termasuk resep berulang.
 *  7. Tagihan: belum bayar, bayar sebagian, dan lunas.
 *  8. Jadwal kontrol (follow_up_date) yang masih akan datang.
 *  9. Penyesuaian jadwal dokter (cuti) di tanggal mendatang.
 * 10. Log integrasi dan jejak audit.
 *
 * Jalankan dengan:
 *   php artisan db:seed --class=FullDemoSeeder
 */
class FullDemoSeeder extends Seeder
{
    use SeedsClinicalContent;

    /** Penanda baris buatan seeder ini, untuk menjaga idempotensi. */
    protected const MARK = 'demo-full';

    protected DocumentNumberService $numbers;

    protected InvoiceService $invoices;

    protected User $registration;

    protected User $nurse;

    protected User $cashier;

    protected User $pharmacy;

    protected User $admin;

    /** @var \Illuminate\Support\Collection<string, Polyclinic> */
    protected $polyclinics;

    /** @var \Illuminate\Support\Collection<string, Doctor> */
    protected $doctors;

    /** @var \Illuminate\Support\Collection<string, Service> */
    protected $services;

    /** @var \Illuminate\Support\Collection<int, Patient> */
    protected $patients;

    protected array $prefix = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];

    public function run(): void
    {
        $this->numbers = app(DocumentNumberService::class);
        $this->invoices = app(InvoiceService::class);

        $this->admin = User::where('email', 'admin@klinik.test')->firstOrFail();
        $this->registration = User::where('email', 'pendaftaran@klinik.test')->firstOrFail();
        $this->nurse = User::where('email', 'perawat@klinik.test')->firstOrFail();
        $this->cashier = User::where('email', 'kasir@klinik.test')->firstOrFail();
        $this->pharmacy = User::where('email', 'farmasi@klinik.test')->firstOrFail();

        $this->polyclinics = Polyclinic::query()->get()->keyBy('code');
        $this->services = Service::query()->get()->keyBy('code');

        $this->doctors = Doctor::query()->with('user')->get()
            ->keyBy(fn (Doctor $d) => $d->user->email);

        $this->patients = Patient::query()->orderBy('id')->get();

        if ($this->patients->isEmpty()) {
            $this->command?->warn('Belum ada pasien. Jalankan DemoDataSeeder lebih dulu.');

            return;
        }

        $this->seedExtraPatients();
        $this->patients = Patient::query()->orderBy('id')->get();

        $this->seedTodayQueue();
        $this->seedMissingDays();
        $this->seedUpcomingBookings();
        $this->seedPartialPayments();
        $this->seedRepeatablePrescriptions();
        $this->seedPendingSupporting();
        $this->seedScheduleOverrides();
        $this->seedIntegrationLogs();

        $this->command?->info('Data dummy lengkap selesai.');
        $this->reportCounts();
    }

    // -----------------------------------------------------------------
    // 1. Pasien tambahan
    // -----------------------------------------------------------------

    protected function seedExtraPatients(): void
    {
        $people = [
            ['Surya Atmaja', 'L', '1974-02-11', '0813-2000-0101', 'Jl. Hang Lekir No. 5', 'Jakarta Pusat', 'O', 'Tidak ada'],
            ['Melati Kusuma', 'P', '1998-04-23', '0813-2000-0102', 'Jl. Kebon Jeruk No. 18', 'Jakarta Barat', 'B', 'Debu'],
            ['Bagas Wirawan', 'L', '1989-07-08', '0813-2000-0103', 'Jl. Cempaka Baru No. 27', 'Jakarta Pusat', 'A', 'Tidak ada'],
            ['Kartika Dewi', 'P', '1983-12-15', '0813-2000-0104', 'Jl. Warung Jati No. 9', 'Jakarta Selatan', 'O', 'Seafood'],
            ['Ilham Nugraha', 'L', '2001-05-02', '0813-2000-0105', 'Jl. Petamburan No. 31', 'Jakarta Pusat', 'AB', 'Tidak ada'],
            ['Rahma Fadillah', 'P', '1994-09-27', '0813-2000-0106', 'Jl. Cipete Raya No. 12', 'Jakarta Selatan', 'B', 'Penisilin'],
            ['Yusuf Maulana', 'L', '1979-03-19', '0813-2000-0107', 'Jl. Kebayoran Baru No. 7', 'Jakarta Selatan', 'O', 'Tidak ada'],
            ['Aisyah Nur', 'P', '2021-08-30', '0813-2000-0108', 'Jl. Pondok Indah No. 44', 'Jakarta Selatan', 'A', 'Tidak ada'],
            ['Gilang Permana', 'L', '1991-11-14', '0813-2000-0109', 'Jl. Daan Mogot No. 62', 'Jakarta Barat', 'B', 'Udang'],
            ['Vina Oktaviani', 'P', '1987-06-06', '0813-2000-0110', 'Jl. Grogol No. 21', 'Jakarta Barat', 'O', 'Tidak ada'],
            ['Ardhi Wibowo', 'L', '1996-01-25', '0813-2000-0111', 'Jl. Cilandak No. 3', 'Jakarta Selatan', 'A', 'Tidak ada'],
            ['Sinta Maharani', 'P', '1992-10-31', '0813-2000-0112', 'Jl. Pasar Minggu No. 16', 'Jakarta Selatan', 'AB', 'Sulfa'],
            ['Rendra Saputra', 'L', '1968-04-04', '0813-2000-0113', 'Jl. Cempaka Putih Tengah No. 8', 'Jakarta Pusat', 'O', 'Tidak ada'],
            ['Nadia Safira', 'P', '2019-12-20', '0813-2000-0114', 'Jl. Sunter Agung No. 55', 'Jakarta Utara', 'B', 'Tidak ada'],
            ['Hendro Susanto', 'L', '1977-08-17', '0813-2000-0115', 'Jl. Kelapa Gading Timur No. 14', 'Jakarta Utara', 'A', 'Tidak ada'],
            ['Marlina Wati', 'P', '1985-02-09', '0813-2000-0116', 'Jl. Pluit Selatan No. 29', 'Jakarta Utara', 'O', 'Aspirin'],
            ['Bayu Aditya', 'L', '2000-07-07', '0813-2000-0117', 'Jl. Tebet Timur No. 41', 'Jakarta Selatan', 'B', 'Tidak ada'],
            ['Clara Wijaya', 'P', '1993-03-03', '0813-2000-0118', 'Jl. Mangga Besar No. 6', 'Jakarta Barat', 'A', 'Tidak ada'],
            ['Farhan Ramadhan', 'L', '2015-09-12', '0813-2000-0119', 'Jl. Kalimalang No. 33', 'Jakarta Timur', 'O', 'Debu'],
            ['Winda Lestari', 'P', '1990-01-28', '0813-2000-0120', 'Jl. Jatinegara No. 19', 'Jakarta Timur', 'B', 'Tidak ada'],
        ];

        $created = 0;

        foreach ($people as [$name, $gender, $birthDate, $phone, $address, $city, $blood, $allergy]) {
            // NIK dipakai sebagai kunci idempotensi.
            $nik = '3171'.str_pad((string) (300000000000 + crc32($name) % 999999999), 12, '0', STR_PAD_LEFT);
            $nik = substr($nik, 0, 16);

            if (Patient::withTrashed()->where('nik', $nik)->exists()) {
                continue;
            }

            $patient = Patient::query()->create([
                'no_rm' => $this->numbers->patientNumber(),
                'nik' => $nik,
                'name' => $name,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'phone' => $phone,
                'email' => strtolower(str_replace([' ', '.', ','], ['.', '', ''], $name)).'@example.id',
                'address' => $address,
                'city' => $city,
                'blood_type' => $blood,
                'responsible_name' => 'Keluarga '.explode(' ', $name)[0],
                'responsible_relation' => 'Keluarga',
                'responsible_phone' => '0813-9001-'.str_pad((string) ($created + 1), 4, '0', STR_PAD_LEFT),
                'allergies' => $allergy,
                'notes' => null,
                'is_active' => true,
            ]);

            $patient->forceFill([
                'created_at' => Carbon::today()->subDays(20 + ($created * 7) % 90)->setTime(10, 0),
            ])->saveQuietly();

            $created++;
        }

        $this->command?->line("  Pasien tambahan: {$created}");
    }

    // -----------------------------------------------------------------
    // 2. Antrean hari ini
    // -----------------------------------------------------------------

    protected function seedTodayQueue(): void
    {
        $today = Carbon::today();

        if (Visit::query()->whereDate('visit_date', $today)->where('notes', self::MARK.'-today')->exists()) {
            $this->command?->line('  Antrean hari ini: sudah ada, dilewati.');

            return;
        }

        // Saat instalasi baru, DemoDataSeeder sudah mengisi kunjungan hari ini.
        // Menambah nomor antrean baru di hari yang sama akan bentrok dengan
        // indeks unik (tanggal, poli, nomor), jadi hari itu dilewati saja.
        if (Visit::query()->whereDate('visit_date', $today)->exists()) {
            $this->command?->line('  Antrean hari ini: sudah terisi data demo, dilewati.');

            return;
        }

        // Satu nomor "dipanggil" saja supaya layar TV menampilkan satu panggilan
        // terakhir yang jelas. Sisanya menyebar di seluruh status alur.
        $plan = [
            ['UMU', 'selesai', 'TDK-EKG', 'diserahkan', 'terverifikasi'],
            ['UMU', 'selesai', null, 'diserahkan', null],
            ['GIG', 'selesai', 'TDK-SCALING', 'diserahkan', null],
            ['ANK', 'selesai', 'TDK-NEBU', 'diserahkan', null],
            ['UMU', 'menunggu_pembayaran', 'TDK-INJEK', 'siap', null],
            ['PDA', 'menunggu_pembayaran', null, 'siap', 'selesai'],
            ['UMU', 'diperiksa_dokter', null, 'menunggu', null],
            ['GIG', 'diperiksa_dokter', 'TDK-TAMBAL', null, null],
            ['ANK', 'diperiksa_perawat', null, null, null],
            ['PDA', 'diperiksa_perawat', null, null, 'menunggu'],
            ['UMU', 'dipanggil', null, null, null],
            ['UMU', 'menunggu', null, null, null],
            ['GIG', 'menunggu', null, null, null],
            ['ANK', 'menunggu', null, null, null],
            ['PDA', 'menunggu', null, null, null],
            ['UMU', 'menunggu', null, null, null],
            ['GIG', 'batal', null, null, null],
        ];

        $counters = [];
        $cursor = 0;

        foreach ($plan as $index => [$polyCode, $status, $procedure, $rx, $lab]) {
            $poly = $this->polyclinics[$polyCode];
            $doctor = $this->doctorFor($polyCode);

            $counters[$poly->id] = ($counters[$poly->id] ?? 0) + 1;

            $checkIn = $today->copy()->setTime(8, 0)->addMinutes($index * 16);
            $called = in_array($status, ['dipanggil', 'diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true);

            $visit = Visit::query()->create([
                'no_kunjungan' => $this->numbers->visitNumber($today->toDateString()),
                'patient_id' => $this->patients[$cursor % $this->patients->count()]->id,
                'polyclinic_id' => $poly->id,
                'doctor_id' => $doctor?->id,
                'visit_date' => $today->toDateString(),
                'queue_number' => $counters[$poly->id],
                'queue_prefix' => $this->prefix[$polyCode],
                'status' => $status,
                'visit_type' => $index % 5 === 0 ? 'asuransi' : 'umum',
                'complaint' => $this->complaintFor($polyCode),
                'check_in_at' => $checkIn,
                // Yang berstatus "dipanggil" dipanggil beberapa menit lalu,
                // supaya layar antrean menampilkannya sebagai panggilan aktif.
                'called_at' => $status === 'dipanggil'
                    ? now()->subMinutes(3)
                    : ($called ? $checkIn->copy()->addMinutes(10) : null),
                'finished_at' => $status === 'selesai' ? $checkIn->copy()->addMinutes(55) : null,
                'created_by' => $this->registration->id,
                'notes' => self::MARK.'-today',
            ]);

            $cursor++;

            if (in_array($status, ['diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true)) {
                $this->createVitals($visit, $this->nurse, $polyCode, $index);
            }

            if (in_array($status, ['diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true)) {
                $this->createMedicalRecord($visit, $polyCode, $index, $doctor?->id);
            }

            if ($procedure && isset($this->services[$procedure])) {
                $this->createProcedure($visit, $this->services[$procedure], $this->nurse);
            }

            if ($rx) {
                $this->createPrescription($visit, $polyCode, $rx, $this->numbers, $this->pharmacy);
            }

            if ($lab) {
                $this->createSupportingRequest($visit, $lab, $polyCode, $this->numbers, $this->admin, $index);
            }

            if (in_array($status, ['menunggu_pembayaran', 'selesai'], true)) {
                $invoice = $this->invoices->generateForVisit($visit, $this->cashier);

                if ($status === 'selesai') {
                    $this->invoices->recordPayment($invoice->refresh(), [
                        'method' => ['tunai', 'qris', 'transfer', 'debit'][$index % 4],
                        'amount' => (float) $invoice->grand_total,
                        'reference_no' => $index % 3 === 0 ? 'REF-'.strtoupper(bin2hex(random_bytes(3))) : null,
                    ], $this->cashier);
                }
            }
        }

        $this->command?->line('  Antrean hari ini: '.count($plan).' kunjungan.');
    }

    // -----------------------------------------------------------------
    // 3. Hari-hari kosong pada 60 hari terakhir
    // -----------------------------------------------------------------

    protected function seedMissingDays(): void
    {
        $filled = 0;

        for ($daysAgo = 1; $daysAgo <= 60; $daysAgo++) {
            $date = Carbon::today()->subDays($daysAgo);

            if (Visit::query()->whereDate('visit_date', $date)->exists()) {
                continue;
            }

            // Volume berbeda tiap hari supaya grafik laporan tidak rata.
            $dailyCount = 5 + (($daysAgo * 5) % 6);
            $counters = [];

            for ($i = 0; $i < $dailyCount; $i++) {
                $polyCode = ['UMU', 'UMU', 'GIG', 'ANK', 'PDA'][($daysAgo + $i) % 5];
                $poly = $this->polyclinics[$polyCode];
                $doctor = $this->doctorFor($polyCode);

                $counters[$poly->id] = ($counters[$poly->id] ?? 0) + 1;

                $status = ($daysAgo + $i) % 13 === 0 ? 'batal' : 'selesai';
                $checkIn = $date->copy()->setTime(8, 0)->addMinutes(($i * 24) + ($poly->sort_order * 4));

                $visit = Visit::query()->create([
                    'no_kunjungan' => $this->numbers->visitNumber($date->toDateString()),
                    'patient_id' => $this->patients[($daysAgo * 3 + $i) % $this->patients->count()]->id,
                    'polyclinic_id' => $poly->id,
                    'doctor_id' => $doctor?->id,
                    'visit_date' => $date->toDateString(),
                    'queue_number' => $counters[$poly->id],
                    'queue_prefix' => $this->prefix[$polyCode],
                    'status' => $status,
                    'visit_type' => $i % 4 === 0 ? 'asuransi' : 'umum',
                    'complaint' => $this->complaintFor($polyCode),
                    'check_in_at' => $checkIn,
                    'called_at' => $status === 'selesai' ? $checkIn->copy()->addMinutes(12) : null,
                    'finished_at' => $status === 'selesai' ? $checkIn->copy()->addMinutes(48) : null,
                    'created_by' => $this->registration->id,
                    'notes' => self::MARK.'-history',
                ]);

                $filled++;

                if ($status === 'batal') {
                    continue;
                }

                $this->createVitals($visit, $this->nurse, $polyCode, $i + $daysAgo);
                $this->createMedicalRecord($visit, $polyCode, $i + $daysAgo, $doctor?->id);

                $procedureCode = match ($polyCode) {
                    'GIG' => ['TDK-SCALING', 'TDK-TAMBAL'][($i + $daysAgo) % 2],
                    'ANK' => 'TDK-NEBU',
                    'PDA' => 'TDK-EKG',
                    default => ['TDK-INJEK', 'TDK-LUKA'][($i + $daysAgo) % 2],
                };

                if (isset($this->services[$procedureCode])) {
                    $this->createProcedure($visit, $this->services[$procedureCode], $this->nurse);
                }

                if (($i + $daysAgo) % 3 === 0) {
                    $this->createPrescription($visit, $polyCode, 'diserahkan', $this->numbers, $this->pharmacy);
                }

                if (($i + $daysAgo) % 7 === 0) {
                    $this->createSupportingRequest($visit, 'terverifikasi', $polyCode, $this->numbers, $this->admin, $i);
                }

                $invoice = $this->invoices->generateForVisit($visit, $this->cashier);
                $this->invoices->recordPayment($invoice->refresh(), [
                    'method' => ['tunai', 'qris', 'transfer', 'debit', 'asuransi'][($i + $daysAgo) % 5],
                    'amount' => (float) $invoice->grand_total,
                ], $this->cashier);

                $this->backdateVisit($visit, $checkIn);
            }
        }

        $this->command?->line("  Hari kosong yang diisi: {$filled} kunjungan.");
    }

    // -----------------------------------------------------------------
    // 4. Reservasi online (kunjungan masa depan)
    // -----------------------------------------------------------------

    protected function seedUpcomingBookings(): void
    {
        $today = Carbon::today();

        if (Visit::query()->where('visit_date', '>', $today)->where('notes', self::MARK.'-booking')->exists()) {
            $this->command?->line('  Reservasi mendatang: sudah ada, dilewati.');

            return;
        }

        $created = 0;

        for ($offset = 1; $offset <= 7; $offset++) {
            $date = $today->copy()->addDays($offset);

            // Portal hanya menerima reservasi pada hari praktik dokter.
            // Jadwal demo: Senin-Kamis, jadi Minggu/Jumat/Sabtu kosong.
            if (! in_array($date->dayOfWeekIso, [1, 2, 3, 4], true)) {
                continue;
            }

            $counters = [];

            foreach (['UMU', 'GIG', 'ANK', 'PDA'] as $slot => $polyCode) {
                $poly = $this->polyclinics[$polyCode];
                $doctor = $this->doctorFor($polyCode);

                if (! $doctor) {
                    continue;
                }

                $bookings = 1 + (($offset + $slot) % 3);

                for ($n = 0; $n < $bookings; $n++) {
                    $counters[$poly->id] = ($counters[$poly->id] ?? 0) + 1;

                    $visit = Visit::query()->create([
                        'no_kunjungan' => $this->numbers->visitNumber($date->toDateString()),
                        'patient_id' => $this->patients[($offset * 5 + $slot * 3 + $n) % $this->patients->count()]->id,
                        'polyclinic_id' => $poly->id,
                        'doctor_id' => $doctor->id,
                        'visit_date' => $date->toDateString(),
                        'queue_number' => $counters[$poly->id],
                        'queue_prefix' => $this->prefix[$polyCode],
                        'status' => Visit::STATUS_MENUNGGU,
                        'visit_type' => $n % 2 === 0 ? 'umum' : 'asuransi',
                        'complaint' => $this->complaintFor($polyCode),
                        'check_in_at' => null,
                        'called_at' => null,
                        'finished_at' => null,
                        'created_by' => $this->registration->id,
                        'notes' => self::MARK.'-booking',
                    ]);

                    $created++;
                }
            }
        }

        $this->command?->line("  Reservasi mendatang: {$created} kunjungan.");
    }

    // -----------------------------------------------------------------
    // 5. Penyesuaian jadwal (cuti)
    // -----------------------------------------------------------------

    protected function seedScheduleOverrides(): void
    {
        $created = 0;

        $plan = [
            ['dokter@klinik.test', 9, false, 'Cuti tahunan'],
            ['dokter2@klinik.test', 12, false, 'Seminar nasional anak'],
            ['dokter3@klinik.test', 15, false, 'Praktik luar kota'],
            ['dokter4@klinik.test', 18, true, 'Jadwal tambahan sore'],
        ];

        foreach ($plan as [$email, $daysAhead, $available, $reason]) {
            $doctor = $this->doctors[$email] ?? null;

            if (! $doctor) {
                continue;
            }

            $date = Carbon::today()->addDays($daysAhead);

            $exists = DoctorScheduleOverride::query()
                ->where('doctor_id', $doctor->id)
                ->whereDate('date', $date)
                ->exists();

            if ($exists) {
                continue;
            }

            DoctorScheduleOverride::query()->create([
                'doctor_id' => $doctor->id,
                'date' => $date->toDateString(),
                'is_available' => $available,
                'start_time' => $available ? '16:00' : null,
                'end_time' => $available ? '20:00' : null,
                'quota' => $available ? 8 : 0,
                'reason' => $reason,
            ]);

            $created++;
        }

        $this->command?->line("  Penyesuaian jadwal: {$created}");
    }

    // -----------------------------------------------------------------
    // 6. Log integrasi
    // -----------------------------------------------------------------

    protected function seedIntegrationLogs(): void
    {
        $configs = IntegrationConfig::query()->get()->keyBy('type');

        if ($configs->isEmpty()) {
            return;
        }

        $samples = [
            ['lab', 'outbound', '/orders', 'POST', 201, 'success', null],
            ['lab', 'inbound', '/results', 'POST', 200, 'success', null],
            ['lab', 'outbound', '/orders', 'POST', 500, 'failed', 'Koneksi ke laboratorium mitra timeout setelah 30 detik.'],
            ['radiologi', 'outbound', '/examinations', 'POST', 201, 'success', null],
            ['apotek', 'outbound', '/prescriptions', 'POST', 200, 'success', null],
            ['payment', 'inbound', '/webhook', 'POST', 401, 'failed', 'Signature webhook tidak valid.'],
            ['asuransi', 'outbound', '/eligibility', 'GET', 200, 'success', null],
        ];

        $created = 0;

        foreach ($samples as $index => [$type, $direction, $endpoint, $method, $code, $status, $error]) {
            $config = $configs[$type] ?? null;

            if (! $config) {
                continue;
            }

            $exists = IntegrationLog::query()
                ->where('integration_config_id', $config->id)
                ->where('endpoint', $endpoint)
                ->where('status', $status)
                ->exists();

            if ($exists) {
                continue;
            }

            $at = Carbon::today()->subDays(3 - ($index % 3))->setTime(9 + $index, 15);

            $log = IntegrationLog::query()->create([
                'integration_config_id' => $config->id,
                'direction' => $direction,
                'endpoint' => $endpoint,
                'method' => $method,
                'request_payload' => ['sample' => true, 'ref' => 'DEMO-'.($index + 1)],
                'response_payload' => $status === 'sukses' ? ['ok' => true] : ['error' => $error],
                'status_code' => $code,
                'status' => $status,
                'retry_count' => $status === 'gagal' ? 1 : 0,
                'error_message' => $error,
            ]);

            $log->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();

            $created++;
        }

        $this->command?->line("  Log integrasi: {$created}");
    }

    // -----------------------------------------------------------------
    // 7. Tagihan yang baru dibayar sebagian
    // -----------------------------------------------------------------

    /**
     * Kasir perlu contoh tagihan "sebagian" untuk menguji alur pembayaran
     * bertahap. Tanpa ini semua tagihan hanya belum_bayar atau lunas.
     */
    protected function seedPartialPayments(): void
    {
        // Sediakan kunjungan lama yang memang belum dibayar, karena data demo
        // hampir seluruhnya sudah lunas sehingga tidak ada bahan untuk diuji.
        $this->seedUnpaidHistory();

        $target = 5;
        $done = Invoice::query()->where('status', 'sebagian')->count();

        if ($done >= $target) {
            $this->command?->line('  Tagihan dibayar sebagian: sudah ada, dilewati.');

            return;
        }

        $targets = Invoice::query()
            ->where('status', 'belum_bayar')
            ->whereHas('visit', fn ($q) => $q->whereDate('visit_date', '<', Carbon::today()))
            ->with('visit')
            ->orderBy('id')
            ->limit($target - $done)
            ->get();

        $created = 0;

        foreach ($targets as $index => $invoice) {
            if ($invoice->payments()->exists()) {
                continue;
            }

            $portion = [0.35, 0.5, 0.6, 0.4, 0.55][$index % 5];
            $amount = round((float) $invoice->grand_total * $portion, 2);

            if ($amount <= 0 || $amount >= (float) $invoice->grand_total) {
                continue;
            }

            $paidAt = now()->subDays(1 + $index);

            $payment = $invoice->payments()->create([
                'no_payment' => $this->numbers->paymentNumber($invoice->visit?->visit_date?->toDateString()),
                'method' => ['tunai', 'qris', 'transfer', 'debit', 'tunai'][$index % 5],
                'amount' => $amount,
                'cashier_id' => $this->cashier->id,
                'paid_at' => $paidAt,
                'notes' => 'Pembayaran sebagian (data demo).',
            ]);

            $payment->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->saveQuietly();

            // recalculate() menetapkan status "sebagian" dan tidak menutup
            // kunjungan, jadi alur layanan tetap terbuka seperti aslinya.
            $this->invoices->recalculate($invoice->refresh());

            $created++;
        }

        $this->command?->line("  Tagihan dibayar sebagian: {$created}");
    }

    /**
     * Kunjungan lama berstatus menunggu pembayaran, sebagai bahan uji
     * pembayaran bertahap dan daftar tunggakan kasir.
     */
    protected function seedUnpaidHistory(): void
    {
        $needed = 5;

        $existing = Visit::query()
            ->where('status', Visit::STATUS_BAYAR)
            ->whereDate('visit_date', '<', Carbon::today())
            ->count();

        if ($existing >= $needed) {
            return;
        }

        for ($i = $existing; $i < $needed; $i++) {
            $date = Carbon::today()->subDays(2 + $i);
            $polyCode = ['UMU', 'GIG', 'ANK', 'PDA', 'UMU'][$i % 5];
            $poly = $this->polyclinics[$polyCode];
            $doctor = $this->doctorFor($polyCode);

            $queueNumber = ((int) Visit::query()
                ->whereDate('visit_date', $date)
                ->where('polyclinic_id', $poly->id)
                ->max('queue_number')) + 1;

            $checkIn = $date->copy()->setTime(9, 30)->addMinutes($i * 20);

            $visit = Visit::query()->create([
                'no_kunjungan' => $this->numbers->visitNumber($date->toDateString()),
                'patient_id' => $this->patients[($i * 7) % $this->patients->count()]->id,
                'polyclinic_id' => $poly->id,
                'doctor_id' => $doctor?->id,
                'visit_date' => $date->toDateString(),
                'queue_number' => $queueNumber,
                'queue_prefix' => $this->prefix[$polyCode],
                'status' => Visit::STATUS_BAYAR,
                'visit_type' => $i % 2 === 0 ? 'umum' : 'asuransi',
                'complaint' => $this->complaintFor($polyCode),
                'check_in_at' => $checkIn,
                'called_at' => $checkIn->copy()->addMinutes(12),
                'finished_at' => null,
                'created_by' => $this->registration->id,
                'notes' => self::MARK.'-unpaid',
            ]);

            $this->createVitals($visit, $this->nurse, $polyCode, $i);
            $this->createMedicalRecord($visit, $polyCode, $i, $doctor?->id);

            $procedureCode = match ($polyCode) {
                'GIG' => 'TDK-SCALING',
                'ANK' => 'TDK-NEBU',
                'PDA' => 'TDK-EKG',
                default => 'TDK-INJEK',
            };

            if (isset($this->services[$procedureCode])) {
                $this->createProcedure($visit, $this->services[$procedureCode], $this->nurse);
            }

            $invoice = $this->invoices->generateForVisit($visit, $this->cashier);

            $invoice->forceFill([
                'created_at' => $checkIn->copy()->addMinutes(50),
                'updated_at' => $checkIn->copy()->addMinutes(50),
            ])->saveQuietly();

            $this->backdateVisit($visit, $checkIn);
        }
    }

    // -----------------------------------------------------------------
    // 8. Resep berulang
    // -----------------------------------------------------------------

    /**
     * Obat kronis (mis. hipertensi, diabetes) wajar diberi resep berulang.
     * Kolom is_repeatable/repeat_count belum pernah terisi di data demo,
     * sehingga tampilan resep berulang tidak bisa diperiksa.
     */
    protected function seedRepeatablePrescriptions(): void
    {
        $target = 8;
        $done = Prescription::query()->where('is_repeatable', true)->count();

        if ($done >= $target) {
            $this->command?->line('  Resep berulang: sudah ada, dilewati.');

            return;
        }

        $prescriptions = Prescription::query()
            ->where('is_repeatable', false)
            ->where('status', 'diserahkan')
            ->latest('id')
            ->limit($target - $done)
            ->get();

        $updated = 0;

        foreach ($prescriptions as $index => $prescription) {
            $prescription->forceFill([
                'is_repeatable' => true,
                'repeat_count' => [1, 2, 3][$index % 3],
            ])->saveQuietly();

            $updated++;
        }

        $this->command?->line("  Resep berulang: {$updated}");
    }

    // -----------------------------------------------------------------
    // 9. Penunjang yang masih menunggu / diproses
    // -----------------------------------------------------------------

    /**
     * Laboratorium dan radiologi butuh contoh permintaan yang belum selesai
     * agar daftar kerja petugas tidak hanya berisi data terverifikasi.
     */
    protected function seedPendingSupporting(): void
    {
        $created = 0;

        $visits = Visit::query()
            ->whereDate('visit_date', today())
            ->whereIn('status', [Visit::STATUS_DIPANGGIL, Visit::STATUS_PERAWAT, Visit::STATUS_DOKTER])
            ->get();

        foreach ($visits as $index => $visit) {
            $polyCode = $this->polyclinics->firstWhere('id', $visit->polyclinic_id)?->code ?? 'UMU';

            if (SupportingRequest::query()->where('visit_id', $visit->id)->exists()) {
                continue;
            }

            $status = $index % 2 === 0 ? 'menunggu' : 'diproses';

            $this->createSupportingRequest($visit, $status, $polyCode, $this->numbers, $this->admin, $index);

            $created++;
        }

        $this->command?->line("  Penunjang menunggu/diproses: {$created}");
    }

    // -----------------------------------------------------------------
    // Bantuan
    // -----------------------------------------------------------------

    protected function doctorFor(string $polyCode): ?Doctor
    {
        $email = [
            'UMU' => 'dokter@klinik.test',
            'GIG' => 'dokter3@klinik.test',
            'ANK' => 'dokter2@klinik.test',
            'PDA' => 'dokter4@klinik.test',
        ][$polyCode] ?? null;

        return $email ? ($this->doctors[$email] ?? null) : null;
    }

    /**
     * Samakan timestamp baris turunan dengan tanggal kunjungan, supaya
     * laporan dan grafik tidak menumpuk di hari ini.
     */
    protected function backdateVisit(Visit $visit, Carbon $at): void
    {
        $visit->forceFill([
            'created_at' => $at->copy()->subMinutes(10),
            'updated_at' => $at->copy()->addMinutes(60),
        ])->saveQuietly();

        foreach ($visit->vitalSigns as $vital) {
            $recorded = $vital->recorded_at?->copy() ?? $at->copy()->addMinutes(10);
            $vital->forceFill(['recorded_at' => $recorded, 'created_at' => $recorded, 'updated_at' => $recorded])->saveQuietly();
        }

        if ($record = $visit->medicalRecord) {
            $finalized = $record->finalized_at?->copy() ?? $at->copy()->addMinutes(35);
            $record->forceFill([
                'created_at' => $at->copy()->addMinutes(20),
                'updated_at' => $finalized,
                'finalized_at' => $finalized,
            ])->saveQuietly();
        }

        foreach ($visit->procedures as $procedure) {
            $procedureAt = $at->copy()->addMinutes(40);
            $procedure->forceFill(['created_at' => $procedureAt, 'updated_at' => $procedureAt])->saveQuietly();
        }

        foreach ($visit->prescriptions as $prescription) {
            $prescriptionAt = $at->copy()->addMinutes(38);
            $prescription->forceFill(['created_at' => $prescriptionAt, 'updated_at' => $prescriptionAt])->saveQuietly();

            if ($prescription->dispensed_at) {
                $prescription->forceFill(['dispensed_at' => $at->copy()->addMinutes(50)])->saveQuietly();
            }
        }

        foreach ($visit->supportingRequests as $request) {
            $requestAt = $at->copy()->addMinutes(30);
            $request->forceFill(['created_at' => $requestAt, 'updated_at' => $requestAt])->saveQuietly();
        }

        if ($invoice = $visit->invoice) {
            $invoiceAt = $at->copy()->addMinutes(52);
            $invoice->forceFill(['created_at' => $invoiceAt, 'updated_at' => $invoiceAt])->saveQuietly();

            foreach ($invoice->payments as $payment) {
                $payment->forceFill([
                    'paid_at' => $invoiceAt->copy()->addMinutes(5),
                    'created_at' => $invoiceAt->copy()->addMinutes(5),
                    'updated_at' => $invoiceAt->copy()->addMinutes(5),
                ])->saveQuietly();
            }
        }
    }

    protected function reportCounts(): void
    {
        $rows = [
            'Pasien' => Patient::query()->count(),
            'Kunjungan' => Visit::query()->count(),
            'Kunjungan hari ini' => Visit::query()->whereDate('visit_date', today())->count(),
            'Kunjungan mendatang' => Visit::query()->whereDate('visit_date', '>', today())->count(),
            'Rekam medis' => DB::table('medical_records')->count(),
            'Resep' => Prescription::query()->count(),
            'Penunjang' => SupportingRequest::query()->count(),
            'Tagihan' => Invoice::query()->count(),
            'Pembayaran' => Payment::query()->count(),
        ];

        foreach ($rows as $label => $value) {
            $this->command?->line('  '.str_pad($label, 22).': '.$value);
        }
    }
}
