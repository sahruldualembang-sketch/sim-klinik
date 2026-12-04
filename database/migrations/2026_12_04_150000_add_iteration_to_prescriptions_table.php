<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penanda iterasi resep (N-1): apakah resep boleh diulang (ditebus
     * berulang) di apotek luar, dan berapa kali pengulangan yang diizinkan.
     */
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->boolean('is_repeatable')->default(false)->after('notes');
            $table->unsignedSmallInteger('repeat_count')->nullable()->after('is_repeatable');
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['is_repeatable', 'repeat_count']);
        });
    }
};
