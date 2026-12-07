<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hapus kolom token "Uji Suara" yang sudah tidak dipakai.
 *
 * Dulu uji suara bekerja dengan menitipkan token ke layar TV, lalu browser
 * TV yang membacakannya. Sekarang suara diputar langsung oleh server
 * (App\Services\AnnouncementService), jadi token tidak lagi diperlukan.
 *
 * Kolom announce_test_sent_at TETAP dipertahankan: dipakai untuk menampilkan
 * kapan uji suara terakhir dilakukan di halaman Pengaturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('clinic_settings', 'announce_test_token')) {
            return;
        }

        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn('announce_test_token');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('clinic_settings', 'announce_test_token')) {
            return;
        }

        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->string('announce_test_token', 40)->nullable();
        });
    }
};
