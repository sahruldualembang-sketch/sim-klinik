<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Polyclinic;
use App\Models\Prescription;
use App\Models\Service;
use App\Models\SupportingRequest;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitProcedure;
use App\Models\VitalSign;
use App\Services\DocumentNumberService;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Database\Seeders\Concerns\SeedsClinicalContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

class DemoDataSeeder extends Seeder
{
    use SeedsClinicalContent;

    public function run(): void
    {
        // Seeder ini membuat data dari nol, bukan menyinkronkan. Menjalankannya
        // dua kali akan menggandakan pasien dan kunjungan (dan gagal karena NIK
        // serta nomor kunjungan unik). Karena itu, kalau data demo sudah ada,
        // lewati saja — pemakaian normal cukup sekali saat instalasi.
        if (Patient::query()->where('nik', 'like', '3171%')->exists()) {
            $this->command?->warn('Data demo sudah ada, DemoDataSeeder dilewati.');

            return;
        }

        $numbers = app(DocumentNumberService::class);
        $invoices = app(InvoiceService::class);

        $admin = User::where('email', 'admin@klinik.test')->firstOrFail();
        $registration = User::where('email', 'pendaftaran@klinik.test')->firstOrFail();
        $nurse = User::where('email', 'perawat@klinik.test')->firstOrFail();
        $cashier = User::where('email', 'kasir@klinik.test')->firstOrFail();
        $pharmacy = User::where('email', 'farmasi@klinik.test')->firstOrFail();

        $polyclinics = Polyclinic::query()->get()->keyBy('code');
        $doctors = Doctor::query()->with('user')->get()->keyBy(fn (Doctor $doctor) => $doctor->user->email);
        $services = Service::query()->get()->keyBy('code');

        $doctorByPoly = [
            'UMU' => $doctors['dokter@klinik.test'] ?? null,
            'GIG' => $doctors['dokter3@klinik.test'] ?? null,
            'ANK' => $doctors['dokter2@klinik.test'] ?? null,
            'PDA' => $doctors['dokter4@klinik.test'] ?? null,
        ];

        $patients = $this->seedPatients($numbers);

        $queuePrefix = ['UMU' => 'A', 'GIG' => 'B', 'ANK' => 'C', 'PDA' => 'D'];

        /*
         * Kunjungan hari ini dengan beragam status agar dashboard, antrean,
         * RME, farmasi, penunjang, dan kasir langsung dapat didemonstrasikan.
         */
        $todayPlan = [
            ['poly' => 'UMU', 'status' => 'selesai', 'procedure' => 'TDK-EKG', 'rx' => 'diserahkan', 'lab' => 'terverifikasi'],
            ['poly' => 'GIG', 'status' => 'selesai', 'procedure' => 'TDK-SCALING', 'rx' => 'diserahkan'],
            ['poly' => 'ANK', 'status' => 'selesai', 'procedure' => 'TDK-NEBU', 'rx' => 'diserahkan'],
            ['poly' => 'PDA', 'status' => 'menunggu_pembayaran', 'procedure' => 'TDK-EKG', 'rx' => 'siap', 'lab' => 'selesai'],
            ['poly' => 'UMU', 'status' => 'menunggu_pembayaran', 'procedure' => 'TDK-INJEK', 'rx' => 'siap'],
            ['poly' => 'UMU', 'status' => 'diperiksa_dokter', 'rx' => 'menunggu'],
            ['poly' => 'GIG', 'status' => 'diperiksa_dokter', 'procedure' => 'TDK-TAMBAL'],
            ['poly' => 'ANK', 'status' => 'diperiksa_perawat', 'rx' => null],
            ['poly' => 'PDA', 'status' => 'diperiksa_perawat', 'rx' => null],
            ['poly' => 'UMU', 'status' => 'dipanggil', 'rx' => null],
            ['poly' => 'UMU', 'status' => 'menunggu', 'rx' => null],
            ['poly' => 'GIG', 'status' => 'menunggu', 'rx' => null],
            ['poly' => 'ANK', 'status' => 'menunggu', 'rx' => null],
            ['poly' => 'PDA', 'status' => 'batal', 'rx' => null],
            ['poly' => 'UMU', 'status' => 'diperiksa_dokter', 'rx' => 'menunggu', 'lab' => 'menunggu'],
            ['poly' => 'GIG', 'status' => 'selesai', 'procedure' => 'TDK-CABUT', 'rx' => 'diserahkan'],
        ];

        $queueCounters = [];
        $patientCursor = 0;

        foreach ($todayPlan as $index => $plan) {
            $poly = $polyclinics[$plan['poly']];
            $doctor = $doctorByPoly[$plan['poly']];
            $patient = $patients[$patientCursor % $patients->count()];
            $patientCursor++;

            $key = $poly->id;
            $queueCounters[$key] = ($queueCounters[$key] ?? 0) + 1;
            $checkIn = Carbon::today()->setTime(8, 0)->addMinutes($index * 18);

            $visit = Visit::query()->create([
                'no_kunjungan' => $numbers->visitNumber(),
                'patient_id' => $patient->id,
                'polyclinic_id' => $poly->id,
                'doctor_id' => $doctor?->id,
                'visit_date' => today()->toDateString(),
                'queue_number' => $queueCounters[$key],
                'queue_prefix' => $queuePrefix[$plan['poly']],
                'status' => $plan['status'],
                'visit_type' => $index % 5 === 0 ? 'asuransi' : 'umum',
                'complaint' => $this->complaintFor($plan['poly']),
                'check_in_at' => $checkIn,
                'called_at' => in_array($plan['status'], ['dipanggil', 'diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true) ? $checkIn->copy()->addMinutes(10) : null,
                'finished_at' => $plan['status'] === 'selesai' ? $checkIn->copy()->addMinutes(55) : null,
                'created_by' => $registration->id,
            ]);

            $needsVitals = in_array($plan['status'], ['diperiksa_perawat', 'diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true);
            if ($needsVitals) {
                $this->createVitals($visit, $nurse, $plan['poly'], $index);
            }

            if (in_array($plan['status'], ['diperiksa_dokter', 'menunggu_pembayaran', 'selesai'], true)) {
                $this->createMedicalRecord($visit, $plan['poly'], $index, $doctor?->id);
            }

            if (! empty($plan['procedure']) && isset($services[$plan['procedure']])) {
                $this->createProcedure($visit, $services[$plan['procedure']], $nurse);
            }

            if (! empty($plan['rx'])) {
                $this->createPrescription($visit, $plan['poly'], $plan['rx'], $numbers, $pharmacy);
            }

            if (! empty($plan['lab'])) {
                $this->createSupportingRequest($visit, $plan['lab'], $plan['poly'], $numbers, $admin, $index);
            }

            if (in_array($plan['status'], ['menunggu_pembayaran', 'selesai'], true)) {
                $invoice = $invoices->generateForVisit($visit, $cashier);
                if ($plan['status'] === 'selesai') {
                    $invoices->recordPayment($invoice->refresh(), [
                        'method' => ['tunai', 'qris', 'transfer', 'debit'][$index % 4],
                        'amount' => (float) $invoice->grand_total,
                        'reference_no' => $index % 3 === 0 ? 'REF-'.strtoupper(bin2hex(random_bytes(3))) : null,
                    ], $cashier);
                }
            }
        }

        /*
         * Riwayat 29 hari terakhir untuk laporan, tren dashboard, dan rekap.
         */
        for ($daysAgo = 1; $daysAgo <= 29; $daysAgo++) {
            $date = Carbon::today()->subDays($daysAgo);
            $dailyCount = 5 + (($daysAgo * 7) % 5);
            $dayQueue = [];

            for ($i = 0; $i < $dailyCount; $i++) {
                $polyCode = ['UMU', 'UMU', 'GIG', 'ANK', 'PDA'][($daysAgo + $i) % 5];
                $poly = $polyclinics[$polyCode];
                $doctor = $doctorByPoly[$polyCode];
                $patient = $patients[($daysAgo * 3 + $i) % $patients->count()];

                $dayQueue[$poly->id] = ($dayQueue[$poly->id] ?? 0) + 1;
                $status = ($daysAgo + $i) % 11 === 0 ? 'batal' : 'selesai';

                $checkIn = $date->copy()->setTime(8, 0)->addMinutes(($i * 25) + ($poly->sort_order * 5));

                $visit = Visit::query()->create([
                    'no_kunjungan' => $numbers->visitNumber($date->toDateString()),
                    'patient_id' => $patient->id,
                    'polyclinic_id' => $poly->id,
                    'doctor_id' => $doctor?->id,
                    'visit_date' => $date->toDateString(),
                    'queue_number' => $dayQueue[$poly->id],
                    'queue_prefix' => $queuePrefix[$polyCode],
                    'status' => $status,
                    'visit_type' => $i % 4 === 0 ? 'asuransi' : 'umum',
                    'complaint' => $this->complaintFor($polyCode),
                    'check_in_at' => $checkIn,
                    'called_at' => $status === 'selesai' ? $checkIn->copy()->addMinutes(12) : null,
                    'finished_at' => $status === 'selesai' ? $checkIn->copy()->addMinutes(48) : null,
                    'created_by' => $registration->id,
                ]);

                if ($status === 'batal') {
                    continue;
                }

                $this->createVitals($visit, $nurse, $polyCode, $i + $daysAgo);
                $this->createMedicalRecord($visit, $polyCode, $i + $daysAgo, $doctor?->id, true);

                $procedureCode = match ($polyCode) {
                    'GIG' => ['TDK-SCALING', 'TDK-TAMBAL'][($i + $daysAgo) % 2],
                    'ANK' => 'TDK-NEBU',
                    'PDA' => 'TDK-EKG',
                    default => ['TDK-INJEK', 'TDK-LUKA'][($i + $daysAgo) % 2],
                };
                if (isset($services[$procedureCode])) {
                    $this->createProcedure($visit, $services[$procedureCode], $nurse);
                }

                if (($i + $daysAgo) % 3 === 0) {
                    $this->createPrescription($visit, $polyCode, 'diserahkan', $numbers, $pharmacy);
                }

                if (($i + $daysAgo) % 7 === 0) {
                    $this->createSupportingRequest($visit, 'terverifikasi', $polyCode, $numbers, $admin, $i);
                }

                $invoice = $invoices->generateForVisit($visit, $cashier);
                $invoices->recordPayment($invoice->refresh(), [
                    'method' => ['tunai', 'qris', 'transfer', 'debit', 'asuransi'][($i + $daysAgo) % 5],
                    'amount' => (float) $invoice->grand_total,
                ], $cashier);
            }
        }

        /*
         * Selaraskan timestamp data historis dengan tanggal kunjungan agar
         * dashboard, laporan, dan audit tidak menumpuk di hari ini.
         */
        $this->normalizeHistoricalTimestamps();

        // Sample audit entries so the audit page is meaningful from the start.
        $samplePatient = $patients->first();
        $sampleRecord = MedicalRecord::query()->latest('id')->first();

        $logs = [
            ['Melihat rekam medis pasien', 'akses-rekam-medis', $sampleRecord, $doctors['dokter@klinik.test']?->user],
            ['Mencetak kuitansi pembayaran', 'kuitansi', Invoice::query()->latest('id')->first(), $cashier],
            ['Memperbarui data pasien', 'pasien-update', $samplePatient, $registration],
            ['Login ke aplikasi', 'autentikasi', null, $admin],
            ['Memverifikasi hasil laboratorium', 'penunjang', SupportingRequest::query()->latest('id')->first(), $admin],
        ];

        foreach ($logs as [$description, $logName, $subject, $causer]) {
            $activity = activity($logName)
                ->withProperties(['ip' => '127.0.0.1', 'user_agent' => 'Demo Seeder'])
                ->causedBy($causer)
                ->event('demo');

            if ($subject) {
                $activity->performedOn($subject);
            }

            $activity->log($description);
        }
    }

    protected function normalizeHistoricalTimestamps(): void
    {
        $visits = Visit::query()
            ->with(['vitalSigns', 'medicalRecord', 'procedures', 'prescriptions', 'supportingRequests', 'invoice.items', 'invoice.payments'])
            ->get();

        foreach ($visits as $visit) {
            $at = $visit->check_in_at?->copy()
                ?? Carbon::parse($visit->visit_date)->setTime(8, 0)->addMinutes($visit->queue_number * 3);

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

            foreach ($visit->procedures as $index => $procedure) {
                $procedureAt = $at->copy()->addMinutes(40 + $index);
                $procedure->forceFill(['created_at' => $procedureAt, 'updated_at' => $procedureAt])->saveQuietly();
            }

            foreach ($visit->prescriptions as $prescription) {
                $prescriptionAt = $at->copy()->addMinutes(38);
                $prescription->forceFill([
                    'created_at' => $prescriptionAt,
                    'updated_at' => $prescription->dispensed_at?->copy() ?? $prescriptionAt,
                ])->saveQuietly();
            }

            foreach ($visit->supportingRequests as $supporting) {
                $requestAt = $at->copy()->addMinutes(42);
                $supporting->forceFill([
                    'created_at' => $requestAt,
                    'updated_at' => $supporting->verified_at?->copy() ?? $requestAt,
                ])->saveQuietly();
            }

            if ($invoice = $visit->invoice) {
                $invoiceAt = $at->copy()->addMinutes(50);
                $paidAt = $invoice->payments->isNotEmpty() ? $at->copy()->addMinutes(55) : null;

                $invoice->forceFill([
                    'created_at' => $invoiceAt,
                    'updated_at' => $paidAt ?? $invoiceAt,
                    'paid_at' => $paidAt,
                ])->saveQuietly();

                foreach ($invoice->items as $item) {
                    $item->forceFill(['created_at' => $invoiceAt, 'updated_at' => $invoiceAt])->saveQuietly();
                }

                foreach ($invoice->payments as $index => $payment) {
                    $paymentAt = $paidAt?->copy()->addMinutes($index) ?? $at->copy()->addMinutes(55 + $index);
                    $payment->forceFill(['paid_at' => $paymentAt, 'created_at' => $paymentAt, 'updated_at' => $paymentAt])->saveQuietly();
                }
            }
        }

        $registrationId = User::query()->where('email', 'pendaftaran@klinik.test')->value('id');
        $cashierId = User::query()->where('email', 'kasir@klinik.test')->value('id');
        $adminId = User::query()->where('email', 'admin@klinik.test')->value('id');

        Activity::query()
            ->whereIn('log_name', ['kunjungan', 'rekam-medis', 'tagihan', 'pasien', 'pengguna', 'resep'])
            ->with('subject')
            ->chunkById(200, function ($activities) use ($registrationId, $cashierId, $adminId) {
                foreach ($activities as $activity) {
                    $subject = $activity->subject;
                    $at = null;

                    if ($subject instanceof Visit) {
                        $at = $subject->check_in_at?->copy();
                    } elseif ($subject instanceof Patient) {
                        $at = $subject->created_at?->copy();
                    } elseif ($subject instanceof User) {
                        $at = $subject->created_at?->copy();
                    } elseif ($subject && method_exists($subject, 'visit')) {
                        $at = $subject->visit?->check_in_at?->copy();
                    }

                    if ($at) {
                        $timestamp = $at->addMinutes(5 + ($activity->id % 45));
                        if ($timestamp->isFuture()) {
                            $timestamp = now()->subMinutes(($activity->id % 30) + 1);
                        }
                        $activity->created_at = $timestamp;
                        $activity->updated_at = $timestamp;
                    }

                    if (! $activity->causer_id) {
                        $causerId = match ($activity->log_name) {
                            'kunjungan', 'pasien' => $registrationId,
                            'rekam-medis', 'resep' => $subject?->doctor?->user_id,
                            'tagihan' => $cashierId,
                            'pengguna' => $adminId,
                            default => null,
                        };

                        if ($causerId) {
                            $activity->causer_type = User::class;
                            $activity->causer_id = $causerId;
                        }
                    }

                    $activity->saveQuietly();
                }
            });
    }

    protected function seedPatients(DocumentNumberService $numbers)
    {
        $people = [
            ['Ahmad Fauzi', 'L', '1985-04-12', '0812-3456-7801', 'Jl. Kebon Sirih No. 12', 'Jakarta Pusat', 'O'],
            ['Siti Aminah', 'P', '1990-08-21', '0812-3456-7802', 'Jl. Cikini Raya No. 4', 'Jakarta Pusat', 'A'],
            ['Budi Hartono', 'L', '1978-01-09', '0812-3456-7803', 'Jl. Matraman No. 77', 'Jakarta Timur', 'B'],
            ['Dewi Anggraini', 'P', '1996-11-30', '0812-3456-7804', 'Jl. Menteng Wadas No. 9', 'Jakarta Pusat', 'AB'],
            ['Rizky Ramadhan', 'L', '2018-06-17', '0812-3456-7805', 'Jl. Kalibata No. 21', 'Jakarta Selatan', 'O'],
            ['Nur Aisyah', 'P', '1992-03-05', '0812-3456-7806', 'Jl. Pramuka No. 45', 'Jakarta Pusat', 'B'],
            ['Agus Setiawan', 'L', '1982-09-14', '0812-3456-7807', 'Jl. Gunung Sahari No. 8', 'Jakarta Pusat', 'O'],
            ['Fitri Handayani', 'P', '1988-12-02', '0812-3456-7808', 'Jl. Salemba No. 33', 'Jakarta Pusat', 'A'],
            ['Joko Susilo', 'L', '1975-05-23', '0812-3456-7809', 'Jl. Cempaka Putih No. 19', 'Jakarta Pusat', 'O'],
            ['Mega Wulandari', 'P', '1999-07-11', '0812-3456-7810', 'Jl. Tebet Barat No. 6', 'Jakarta Selatan', 'AB'],
            ['Hendra Gunawan', 'L', '1987-02-28', '0812-3456-7811', 'Jl. Bendungan Hilir No. 14', 'Jakarta Pusat', 'O'],
            ['Linda Marlina', 'P', '1994-10-19', '0812-3456-7812', 'Jl. Kramat Raya No. 52', 'Jakarta Pusat', 'B'],
            ['Dimas Prasetyo', 'L', '2016-04-07', '0812-3456-7813', 'Jl. Duren Tiga No. 3', 'Jakarta Selatan', 'O'],
            ['Ayu Lestari', 'P', '1991-01-16', '0812-3456-7814', 'Jl. Panglima Polim No. 28', 'Jakarta Selatan', 'A'],
            ['Eko Wijayanto', 'L', '1980-08-08', '0812-3456-7815', 'Jl. Tomang Raya No. 41', 'Jakarta Barat', 'O'],
            ['Ratna Sari', 'P', '1989-06-25', '0812-3456-7816', 'Jl. Tanjung Duren No. 11', 'Jakarta Barat', 'B'],
            ['Fajar Hidayat', 'L', '1993-03-13', '0812-3456-7817', 'Jl. Kemanggisan No. 7', 'Jakarta Barat', 'O'],
            ['Intan Permata', 'P', '1997-09-04', '0812-3456-7818', 'Jl. Kebayoran Lama No. 90', 'Jakarta Selatan', 'AB'],
            ['Bayu Saputra', 'L', '1984-12-27', '0812-3456-7819', 'Jl. Fatmawati No. 15', 'Jakarta Selatan', 'O'],
            ['Wulan Sari', 'P', '1995-05-18', '0812-3456-7820', 'Jl. Radio Dalam No. 22', 'Jakarta Selatan', 'A'],
            ['Arif Rahman', 'L', '1979-11-06', '0812-3456-7821', 'Jl. Pluit Raya No. 5', 'Jakarta Utara', 'O'],
            ['Nabila Putri', 'P', '2020-02-14', '0812-3456-7822', 'Jl. Kelapa Gading No. 18', 'Jakarta Utara', 'B'],
            ['Teguh Santoso', 'L', '1972-07-30', '0812-3456-7823', 'Jl. Sunter Jaya No. 31', 'Jakarta Utara', 'O'],
            ['Rini Astuti', 'P', '1986-04-22', '0812-3456-7824', 'Jl. Yos Sudarso No. 66', 'Jakarta Utara', 'A'],
            ['Yoga Pratama', 'L', '1998-08-15', '0812-3456-7825', 'Jl. Ciputat Raya No. 9', 'Jakarta Selatan', 'O'],
            ['Sari Dewi', 'P', '1990-12-09', '0812-3456-7826', 'Jl. Bintaro Utama No. 44', 'Jakarta Selatan', 'B'],
            ['Dedi Kurniawan', 'L', '1981-10-01', '0812-3456-7827', 'Jl. Pesanggrahan No. 17', 'Jakarta Selatan', 'O'],
            ['Maya Anggita', 'P', '1993-06-12', '0812-3456-7828', 'Jl. Gandaria No. 25', 'Jakarta Selatan', 'AB'],
            ['Reza Maulana', 'L', '2019-03-21', '0812-3456-7829', 'Jl. Jagakarsa No. 2', 'Jakarta Selatan', 'O'],
            ['Anisa Rahma', 'P', '2015-11-11', '0812-3456-7830', 'Jl. Lenteng Agung No. 38', 'Jakarta Selatan', 'A'],
        ];

        $allergies = ['Tidak ada', 'Tidak ada', 'Penisilin', 'Debu', 'Seafood', 'Tidak ada', 'Udang', 'Tidak ada'];

        $patients = collect();

        foreach ($people as $index => [$name, $gender, $birthDate, $phone, $address, $city, $blood]) {
            $createdAt = Carbon::today()->subDays((int) (($index * 13) % 150))->setTime(9, 15);

            $patient = Patient::query()->create([
                'no_rm' => 'RM-'.str_pad((string) ($index + 1), 6, '0', STR_PAD_LEFT),
                'nik' => '3171'.str_pad((string) (100000000000 + $index * 7919), 12, '0', STR_PAD_LEFT),
                'name' => $name,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'phone' => $phone,
                'email' => strtolower(str_replace([' ', '.', ','], ['.', '', ''], $name)).'@example.id',
                'address' => $address,
                'city' => $city,
                'blood_type' => $blood,
                'responsible_name' => $index % 3 === 0 ? 'Keluarga '.explode(' ', $name)[0] : null,
                'responsible_relation' => $index % 3 === 0 ? 'Istri/Suami' : null,
                'responsible_phone' => $index % 3 === 0 ? '0813-9000-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT) : null,
                'allergies' => $allergies[$index % count($allergies)],
                'notes' => null,
                'is_active' => true,
            ]);

            $patient->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            $patients->push($patient);
        }

        return $patients;
    }
}