<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\DoctorScheduleOverride;
use App\Models\Polyclinic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ClinicSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ClinicMasterSeeder::class);

        $staff = [
            ['name' => 'Sahrul Ramadhan', 'email' => 'admin@klinik.test', 'role' => 'admin', 'phone' => '0812-1000-0001'],
            ['name' => 'Rina Amelia', 'email' => 'pendaftaran@klinik.test', 'role' => 'pendaftaran', 'phone' => '0812-1000-0002'],
            ['name' => 'Ns. Dewi Lestari', 'email' => 'perawat@klinik.test', 'role' => 'perawat', 'phone' => '0812-1000-0003'],
            ['name' => 'Fajar Nugroho', 'email' => 'kasir@klinik.test', 'role' => 'kasir', 'phone' => '0812-1000-0004'],
            ['name' => 'Siti Rahma', 'email' => 'farmasi@klinik.test', 'role' => 'farmasi', 'phone' => '0812-1000-0005'],
            ['name' => 'H. Bambang Wijaya', 'email' => 'pemilik@klinik.test', 'role' => 'pemilik', 'phone' => '0812-1000-0006'],
            ['name' => 'Rizky Pratama', 'email' => 'keuangan@klinik.test', 'role' => 'keuangan', 'phone' => '0812-1000-0007'],
            ['name' => 'Nadia Putri, A.Md.AK', 'email' => 'laboratorium@klinik.test', 'role' => 'laboratorium', 'phone' => '0812-1000-0008'],
        ];

        foreach ($staff as $person) {
            $user = User::query()->updateOrCreate(
                ['email' => $person['email']],
                [
                    'name' => $person['name'],
                    'password' => Hash::make('password'),
                    'phone' => $person['phone'],
                    // Akun farmasi dinonaktifkan: klinik berdiri sendiri tanpa
                    // apotek internal. Peran + permission tetap ada di kode,
                    // hanya tidak bisa dipakai login.
                    'is_active' => $person['role'] !== 'farmasi',
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$person['role']]);
        }

        $doctors = [
            ['name' => 'dr. Andi Pratama', 'email' => 'dokter@klinik.test', 'poly' => 'UMU', 'specialization' => 'Dokter Umum', 'sip' => 'SIP/446/DU/2024', 'str' => 'STR-3311220045'],
            ['name' => 'dr. Maya Sari, Sp.A', 'email' => 'dokter2@klinik.test', 'poly' => 'ANK', 'specialization' => 'Spesialis Anak', 'sip' => 'SIP/446/DA/2023', 'str' => 'STR-3311220088'],
            ['name' => 'drg. Rina Kartika', 'email' => 'dokter3@klinik.test', 'poly' => 'GIG', 'specialization' => 'Dokter Gigi', 'sip' => 'SIP/446/DG/2024', 'str' => 'STR-3311220102'],
            ['name' => 'dr. Budi Santoso, Sp.PD', 'email' => 'dokter4@klinik.test', 'poly' => 'PDA', 'specialization' => 'Spesialis Penyakit Dalam', 'sip' => 'SIP/446/DPD/2022', 'str' => 'STR-3311220231'],
        ];

        foreach ($doctors as $data) {
            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'phone' => '0813-2000-'.str_pad((string) (array_search($data['email'], array_column($doctors, 'email')) + 1), 4, '0', STR_PAD_LEFT),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles(['dokter']);

            $doctor = Doctor::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'polyclinic_id' => Polyclinic::query()->where('code', $data['poly'])->value('id'),
                    'specialization' => $data['specialization'],
                    'sip_number' => $data['sip'],
                    'str_number' => $data['str'],
                    'is_active' => true,
                ]
            );

            foreach ([1, 2, 3, 4, 5, 6] as $day) {
                DoctorSchedule::query()->updateOrCreate(
                    ['doctor_id' => $doctor->id, 'day_of_week' => $day, 'start_time' => '08:00:00'],
                    [
                        'polyclinic_id' => $doctor->polyclinic_id,
                        'end_time' => $day === 6 ? '13:00:00' : '14:00:00',
                        'quota' => $day === 6 ? 12 : 20,
                        'is_active' => true,
                    ]
                );
            }
        }

        $doctor = Doctor::query()->whereHas('user', fn ($q) => $q->where('email', 'dokter@klinik.test'))->first();
        if ($doctor) {
            $date = today()->addDays(7);

            // Kolom date disimpan sebagai datetime, sehingga pencarian dengan
            // string 'Y-m-d' tidak pernah cocok dan updateOrCreate berakhir
            // dengan insert yang melanggar indeks unik. Bandingkan per tanggal.
            $override = DoctorScheduleOverride::query()
                ->where('doctor_id', $doctor->id)
                ->whereDate('date', $date->toDateString())
                ->first();

            if ($override) {
                $override->update([
                    'is_available' => false,
                    'reason' => 'Cuti tahunan',
                ]);
            } else {
                DoctorScheduleOverride::query()->create([
                    'doctor_id' => $doctor->id,
                    'date' => $date->toDateString(),
                    'is_available' => false,
                    'reason' => 'Cuti tahunan',
                ]);
            }
        }
    }
}