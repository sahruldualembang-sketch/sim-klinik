<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemicu "Uji Suara" dari halaman Pengaturan ke layar antrean.
 *
 * Admin menekan Uji Suara di Pengaturan -> token diperbarui. Layar TV
 * (yang memuat ulang tiap 20 detik) melihat token baru lalu membacakan
 * kalimat uji. Jadi yang diuji benar-benar speaker TV, bukan speaker admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->string('announce_test_token', 40)
                ->nullable()
                ->after('announce_sound_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn('announce_test_token');
        });
    }
};
