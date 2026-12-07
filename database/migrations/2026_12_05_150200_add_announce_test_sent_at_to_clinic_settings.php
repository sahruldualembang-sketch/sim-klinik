<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Waktu pengiriman "Uji Suara".
 *
 * Token uji disimpan di database dan dibaca layar TV. Tanpa batas waktu,
 * token lama akan diputar ulang setiap kali layar TV dibuka dengan
 * penyimpanan browser baru (mis. TV baru dinyalakan ulang / cache dibersihkan),
 * sehingga kalimat uji berbunyi sendiri tanpa ada yang menekan tombol.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->timestamp('announce_test_sent_at')
                ->nullable()
                ->after('announce_test_token');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_settings', function (Blueprint $table) {
            $table->dropColumn('announce_test_sent_at');
        });
    }
};
