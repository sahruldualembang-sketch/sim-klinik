<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('no_rujukan', 30)->unique();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_polyclinic_id')->constrained('polyclinics')->restrictOnDelete();
            $table->foreignId('from_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->string('type', 20); // internal | eksternal
            $table->foreignId('target_polyclinic_id')->nullable()->constrained('polyclinics')->nullOnDelete();
            $table->foreignId('target_doctor_id')->nullable()->constrained('doctors')->nullOnDelete();
            $table->foreignId('target_visit_id')->nullable()->constrained('visits')->nullOnDelete();
            $table->string('external_facility', 150)->nullable();
            $table->string('external_department', 120)->nullable();
            $table->text('reason');
            $table->text('clinical_summary')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'created_at']);
            $table->index(['patient_id', 'created_at']);
        });

        Schema::table('supporting_requests', function (Blueprint $table) {
            $table->text('symptoms')->nullable()->after('clinical_notes');
            $table->text('entry_reason')->nullable()->after('symptoms');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $labRole = Role::where('name', 'laboratorium')->where('guard_name', 'web')->first();
        if ($labRole) {
            Permission::findOrCreate('supporting.create', 'web');
            $labRole->givePermissionTo('supporting.create');
        }
    }

    public function down(): void
    {
        Schema::table('supporting_requests', function (Blueprint $table) {
            $table->dropColumn(['symptoms', 'entry_reason']);
        });

        Schema::dropIfExists('referrals');
    }
};
