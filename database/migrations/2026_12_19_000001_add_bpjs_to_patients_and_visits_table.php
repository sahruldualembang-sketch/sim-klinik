<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('bpjs_number', 30)->nullable()->after('nik');
        });

        Schema::table('visits', function (Blueprint $table) {
            $table->string('bpjs_number', 30)->nullable()->after('visit_type');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('bpjs_number');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn('bpjs_number');
        });
    }
};
