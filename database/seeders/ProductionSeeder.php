<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder untuk lingkungan produksi.
 *
 * Yang dibuat:
 * - Peran & permission (RolePermissionSeeder)
 * - Data master klinik: profil, poli, layanan/tarif, konfigurasi integrasi nonaktif
 * - Satu akun admin dari environment variable
 *
 * Yang TIDAK dibuat: akun demo, pasien/kunjungan/tagihan demo.
 *
 * Pemakaian:
 *   ADMIN_EMAIL=admin@klinik-anda.id \
 *   ADMIN_PASSWORD='<minimal 12 karakter>' \
 *   ADMIN_NAME='Nama Admin' \
 *   php artisan db:seed --class=ProductionSeeder --force
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            ClinicMasterSeeder::class,
        ]);

        $email = trim((string) env('ADMIN_EMAIL', ''));
        $password = (string) env('ADMIN_PASSWORD', '');
        $name = trim((string) env('ADMIN_NAME', 'Administrator Klinik'));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('ADMIN_EMAIL wajib diisi dengan alamat email yang valid. Contoh: ADMIN_EMAIL=admin@klinik-anda.id php artisan db:seed --class=ProductionSeeder --force');
        }

        if (strlen($password) < 12) {
            throw new \RuntimeException('ADMIN_PASSWORD wajib diisi, minimal 12 karakter. Jangan memakai kata sandi default atau kata sandi demo.');
        }

        if (in_array(strtolower($password), ['password', 'password123!', 'admin123456'], true)) {
            throw new \RuntimeException('ADMIN_PASSWORD terlalu lemah dan sama dengan kata sandi demo.');
        }

        $admin = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'Administrator Klinik',
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $admin->syncRoles(['admin']);

        $this->command?->info("Akun admin siap: {$email}");
        $this->command?->warn('Ganti kata sandi admin setelah login pertama dan aktifkan HTTPS.');
    }
}