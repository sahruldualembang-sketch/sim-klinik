<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambahkan teks pengumuman antrean yang bisa diubah dari halaman Pengaturan.
 *
 * Placeholder yang didukung:
 *   {nomor}  -> kode antrean, mis. "B-003"
 *   {poli}   -> nama poli, mis. "Poli Gigi"
 *   {dokter} -> nama dokter, mis. "dr. Sari"
 *
 * Semua kolom nullable + default, jadi data lama tidak terpengaruh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->string('announce_template', 300)
                ->nullable()
                ->after('queue_prefix');

            $table->string('announce_test_text', 300)
                ->nullable()
                ->after('announce_template');

            $table->boolean('announce_doctor')
                ->default(false)
                ->after('announce_test_text');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn([
                'announce_template',
                'announce_test_text',
                'announce_doctor',
            ]);
        });
    }
};
