<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ClinicSeeder::class,
            DemoDataSeeder::class,
            // Melengkapi data demo agar semua modul punya contoh: antrean
            // hari ini, tagihan sebagian, resep berulang, penunjang yang
            // masih menunggu, reservasi mendatang, dan log integrasi.
            FullDemoSeeder::class,
        ]);
    }
}