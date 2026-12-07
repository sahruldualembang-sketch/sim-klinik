<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Status suara pengumuman dipindahkan dari localStorage browser TV
 * ke database, supaya bisa dikendalikan dari halaman Pengaturan.
 *
 * Sebelumnya layar antrean punya tombol "Aktifkan Suara" dan "Uji Suara".
 * Tombol itu dihapus dari layar TV (permintaan user 2026-12-05) dan
 * kendalinya dipindah ke Pengaturan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->boolean('announce_sound_enabled')
                ->default(true)
                ->after('announce_doctor');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn('announce_sound_enabled');
        });
    }
};
