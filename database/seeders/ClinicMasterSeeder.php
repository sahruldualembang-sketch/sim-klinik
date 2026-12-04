<?php

namespace Database\Seeders;

use App\Models\ClinicSetting;
use App\Models\IntegrationConfig;
use App\Models\Polyclinic;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Data master klinik yang aman untuk produksi:
 * profil klinik, poli, layanan/tarif, dan konfigurasi integrasi (nonaktif).
 *
 * Tidak membuat akun pengguna maupun data pasien demo.
 */
class ClinicMasterSeeder extends Seeder
{
    public function run(): void
    {
        ClinicSetting::query()->updateOrCreate(['id' => 1], [
            'name' => 'Klinik Sehat Nusantara',
            'tagline' => 'Melayani dengan hati, tumbuh bersama keluarga.',
            'address' => 'Jl. Merdeka No. 88, Kel. Menteng, Jakarta Pusat 10310',
            'phone' => '021-3155 8899',
            'email' => 'halo@sehatnusantara.id',
            'website' => 'https://sehatnusantara.id',
            'sip_number' => 'SIP/503/1.779/-1.779.3/2026',
            'operational_hours' => [
                'senin' => '08:00 - 21:00',
                'selasa' => '08:00 - 21:00',
                'rabu' => '08:00 - 21:00',
                'kamis' => '08:00 - 21:00',
                'jumat' => '08:00 - 20:00',
                'sabtu' => '08:00 - 16:00',
                'minggu' => 'Tutup',
            ],
            'rm_prefix' => 'RM',
            'invoice_prefix' => 'INV',
            'prescription_prefix' => 'RSP',
            'queue_prefix' => 'A',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
        ]);

        $polyclinics = [
            ['code' => 'UMU', 'name' => 'Poli Umum', 'description' => 'Pelayanan kesehatan umum dan konsultasi dokter.', 'color' => '#4f46e5', 'sort_order' => 1],
            ['code' => 'GIG', 'name' => 'Poli Gigi', 'description' => 'Pemeriksaan, perawatan, dan tindakan gigi mulut.', 'color' => '#f59e0b', 'sort_order' => 2],
            ['code' => 'ANK', 'name' => 'Poli Anak', 'description' => 'Tumbuh kembang, imunisasi, dan konsultasi anak.', 'color' => '#ec4899', 'sort_order' => 3],
            ['code' => 'PDA', 'name' => 'Poli Penyakit Dalam', 'description' => 'Konsultasi penyakit dalam dan penyakit kronis.', 'color' => '#0ea5e9', 'sort_order' => 4],
        ];

        foreach ($polyclinics as $polyclinic) {
            Polyclinic::query()->updateOrCreate(['code' => $polyclinic['code']], $polyclinic);
        }

        $services = [
            ['code' => 'KONS-UMU', 'name' => 'Konsultasi Dokter Umum', 'category' => 'konsultasi', 'price' => 50000],
            ['code' => 'KONS-GIG', 'name' => 'Konsultasi Dokter Gigi', 'category' => 'konsultasi', 'price' => 75000],
            ['code' => 'KONS-ANK', 'name' => 'Konsultasi Dokter Anak', 'category' => 'konsultasi', 'price' => 85000],
            ['code' => 'KONS-PDA', 'name' => 'Konsultasi Penyakit Dalam', 'category' => 'konsultasi', 'price' => 120000],
            ['code' => 'TDK-NEBU', 'name' => 'Nebulizer', 'category' => 'tindakan', 'price' => 75000],
            ['code' => 'TDK-INJEK', 'name' => 'Injeksi / Suntik', 'category' => 'tindakan', 'price' => 35000],
            ['code' => 'TDK-LUKA', 'name' => 'Perawatan Luka Ringan', 'category' => 'tindakan', 'price' => 85000],
            ['code' => 'TDK-EKG', 'name' => 'Pemeriksaan EKG', 'category' => 'tindakan', 'price' => 100000],
            ['code' => 'TDK-SCALING', 'name' => 'Pembersihan Karang Gigi', 'category' => 'tindakan', 'price' => 175000],
            ['code' => 'TDK-TAMBAL', 'name' => 'Tambal Gigi Komposit', 'category' => 'tindakan', 'price' => 250000],
            ['code' => 'TDK-CABUT', 'name' => 'Pencabutan Gigi', 'category' => 'tindakan', 'price' => 200000],
            ['code' => 'LAB-DARAH', 'name' => 'Pemeriksaan Darah Lengkap', 'category' => 'lab', 'price' => 135000],
            ['code' => 'LAB-GULA', 'name' => 'Gula Darah Sewaktu', 'category' => 'lab', 'price' => 45000],
            ['code' => 'LAB-KOLEST', 'name' => 'Profil Lipid', 'category' => 'lab', 'price' => 175000],
            ['code' => 'RAD-THORAX', 'name' => 'Rontgen Thorax PA', 'category' => 'radiologi', 'price' => 185000],
            ['code' => 'RAD-USG', 'name' => 'USG Abdomen', 'category' => 'radiologi', 'price' => 250000],
        ];

        foreach ($services as $service) {
            Service::query()->updateOrCreate(['code' => $service['code']], $service + ['is_active' => true]);
        }

        $integrations = [
            ['type' => 'apotek', 'name' => 'Apotek Mitra Sehat', 'base_url' => 'https://api.apotek-mitra.example/v1'],
            ['type' => 'lab', 'name' => 'Laboratorium Prodia', 'base_url' => 'https://api.lab-prodia.example/v2'],
            ['type' => 'radiologi', 'name' => 'Radiologi Citra Medika', 'base_url' => 'https://api.radiologi-citra.example/v1'],
            ['type' => 'payment', 'name' => 'Payment Gateway', 'base_url' => 'https://api.payment.example/v1'],
            ['type' => 'asuransi', 'name' => 'Asuransi / BPJS', 'base_url' => 'https://api.bpjs.example/v1'],
        ];

        foreach ($integrations as $integration) {
            IntegrationConfig::query()->updateOrCreate(
                ['type' => $integration['type']],
                [
                    'name' => $integration['name'],
                    'base_url' => $integration['base_url'],
                    'api_key' => null,
                    'is_active' => false,
                    'settings' => ['timeout' => 15, 'retry' => 3],
                ]
            );
        }
    }
}