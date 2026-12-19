<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\ProcedureController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupportingRequestController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VitalSignController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Layar antrean ruang tunggu: hanya menampilkan nomor antrean, poli, dan dokter.
Route::get('antrean/display', [QueueController::class, 'display'])->name('queues.display');
Route::get('antrean/display/data', [QueueController::class, 'displayData'])->name('queues.display.data');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->middleware('can:dashboard.view')->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Pendaftaran & antrean
    Route::get('pendaftaran', [RegistrationController::class, 'index'])->middleware('can:registrations.view')->name('registrations.index');
    Route::get('pendaftaran/baru', [RegistrationController::class, 'create'])->middleware('can:registrations.create')->name('registrations.create');
    Route::post('pendaftaran', [RegistrationController::class, 'store'])->middleware('can:registrations.create')->name('registrations.store');
    Route::patch('pendaftaran/{visit}/tujuan', [RegistrationController::class, 'assign'])->middleware('can:registrations.create')->name('registrations.assign');
    Route::get('pendaftaran/{visit}/karcis', [RegistrationController::class, 'ticket'])->middleware('can:registrations.view')->name('registrations.ticket');

    Route::get('antrean', [QueueController::class, 'index'])->middleware('can:queues.view')->name('queues.index');
    Route::post('antrean/berikutnya', [QueueController::class, 'callNext'])->middleware('can:queues.manage')->name('queues.call-next');
    Route::post('antrean/{visit}/panggil', [QueueController::class, 'call'])->middleware('can:queues.manage')->name('queues.call');
    Route::patch('antrean/{visit}/status', [QueueController::class, 'updateStatus'])->middleware('can:queues.manage')->name('queues.status');

    // Pasien
    Route::get('patients/search', [PatientController::class, 'search'])->middleware('can:patients.view')->name('patients.search');
    Route::resource('patients', PatientController::class)->middleware('can:patients.view');
    Route::post('patients/{patient}/restore', [PatientController::class, 'restore'])->middleware('can:patients.view')->name('patients.restore');

    // Jadwal dokter
    Route::get('jadwal-dokter', [ScheduleController::class, 'index'])->middleware('can:schedules.view')->name('schedules.index');
    Route::post('jadwal-dokter', [ScheduleController::class, 'store'])->middleware('can:schedules.manage')->name('schedules.store');
    Route::put('jadwal-dokter/{schedule}', [ScheduleController::class, 'update'])->middleware('can:schedules.manage')->name('schedules.update');
    Route::delete('jadwal-dokter/{schedule}', [ScheduleController::class, 'destroy'])->middleware('can:schedules.manage')->name('schedules.destroy');
    Route::post('jadwal-dokter/override', [ScheduleController::class, 'storeOverride'])->middleware('can:schedules.manage')->name('schedules.override.store');
    Route::delete('jadwal-dokter/override/{override}', [ScheduleController::class, 'destroyOverride'])->middleware('can:schedules.manage')->name('schedules.override.destroy');

    // Tanda vital
    Route::get('kunjungan/{visit}/vital-signs', [VitalSignController::class, 'create'])->middleware('can:vitals.create')->name('vitals.create');
    Route::post('kunjungan/{visit}/vital-signs', [VitalSignController::class, 'store'])->middleware('can:vitals.create')->name('vitals.store');

    // Rekam medis
    Route::get('rekam-medis', [MedicalRecordController::class, 'index'])->middleware('can:medical-records.view')->name('medical-records.index');
    Route::get('rekam-medis/{visit}', [MedicalRecordController::class, 'show'])->middleware('can:medical-records.view')->name('medical-records.show');
    Route::get('rekam-medis/{visit}/edit', [MedicalRecordController::class, 'edit'])->middleware('can:medical-records.update')->name('medical-records.edit');
    Route::put('rekam-medis/{visit}', [MedicalRecordController::class, 'update'])->middleware('can:medical-records.update')->name('medical-records.update');

    // Pemeriksaan & tindakan
    Route::get('tindakan', [ProcedureController::class, 'index'])->middleware('can:procedures.view')->name('procedures.index');
    Route::get('tindakan/{visit}/kelola', [ProcedureController::class, 'manage'])->middleware('can:procedures.view')->name('procedures.manage');
    Route::post('tindakan/{visit}', [ProcedureController::class, 'store'])->middleware('can:procedures.create')->name('procedures.store');
    Route::delete('tindakan/item/{procedure}', [ProcedureController::class, 'destroy'])->middleware('can:procedures.delete')->name('procedures.destroy');

    // Resep
    Route::get('resep', [PrescriptionController::class, 'index'])->middleware('can:prescriptions.view')->name('prescriptions.index');
    Route::get('resep/baru', [PrescriptionController::class, 'create'])->middleware('can:prescriptions.create')->name('prescriptions.create');
    Route::post('resep', [PrescriptionController::class, 'store'])->middleware('can:prescriptions.create')->name('prescriptions.store');
    Route::get('resep/{prescription}', [PrescriptionController::class, 'show'])->middleware('can:prescriptions.view')->name('prescriptions.show');
    Route::get('resep/{prescription}/pdf', [PrescriptionController::class, 'pdf'])->middleware('can:prescriptions.view')->name('prescriptions.pdf');
    Route::patch('resep/{prescription}/status', [PrescriptionController::class, 'updateStatus'])->name('prescriptions.status');

    // Penunjang
    Route::get('penunjang', [SupportingRequestController::class, 'index'])->middleware('can:supporting.view')->name('supporting.index');
    Route::get('penunjang/baru', [SupportingRequestController::class, 'create'])->middleware('can:supporting.create')->name('supporting.create');
    Route::post('penunjang', [SupportingRequestController::class, 'store'])->middleware('can:supporting.create')->name('supporting.store');
    Route::get('penunjang/{supporting}', [SupportingRequestController::class, 'show'])->middleware('can:supporting.view')->name('supporting.show');
    Route::get('penunjang/{supporting}/lampiran', [SupportingRequestController::class, 'attachment'])->middleware('can:supporting.view')->name('supporting.attachment');
    Route::patch('penunjang/{supporting}', [SupportingRequestController::class, 'update'])->middleware('can:supporting.verify')->name('supporting.update');

    // Rujukan (internal antar poli & eksternal ke RS lain)
    Route::get('rujukan', [ReferralController::class, 'index'])->middleware('can:medical-records.view')->name('referrals.index');
    Route::get('rujukan/baru', [ReferralController::class, 'create'])->middleware('can:medical-records.update')->name('referrals.create');
    Route::post('rujukan', [ReferralController::class, 'store'])->middleware('can:medical-records.update')->name('referrals.store');
    Route::get('rujukan/{referral}/pdf', [ReferralController::class, 'pdf'])->middleware('can:medical-records.view')->name('referrals.pdf');

    // Kasir
    Route::get('kasir', [CashierController::class, 'index'])->middleware('can:invoices.view')->name('cashier.index');
    Route::get('kasir/{invoice}', [CashierController::class, 'show'])->middleware('can:invoices.view')->name('cashier.show');
    Route::post('kasir/kunjungan/{visit}/tagihan', [CashierController::class, 'generate'])->middleware('can:invoices.create')->name('cashier.generate');
    Route::post('kasir/{invoice}/bayar', [CashierController::class, 'pay'])->middleware('can:invoices.pay')->name('cashier.pay');
    Route::get('kasir/{invoice}/kuitansi', [CashierController::class, 'receipt'])->middleware('can:invoices.view')->name('cashier.receipt');

    // Laporan
    Route::get('laporan', [ReportController::class, 'index'])->middleware('can:reports.view')->name('reports.index');
    Route::get('laporan/pdf', [ReportController::class, 'pdf'])->middleware('can:reports.export')->name('reports.pdf');
    Route::get('laporan/excel', [ReportController::class, 'excel'])->middleware('can:reports.export')->name('reports.excel');

    // Pengaturan klinik & master data
    Route::get('pengaturan', [SettingController::class, 'edit'])->middleware('can:settings.view')->name('settings.edit');
    Route::get('pengaturan/qr-pendaftaran/pdf', [SettingController::class, 'portalQrPdf'])->middleware('can:settings.view')->name('settings.portal-qr.pdf');
    Route::put('pengaturan', [SettingController::class, 'update'])->middleware('can:settings.manage')->name('settings.update');
    Route::post('pengaturan/uji-suara', [SettingController::class, 'testAnnouncement'])->middleware('can:settings.manage')->name('settings.announce.test');
    Route::post('pengaturan/suara', [SettingController::class, 'toggleAnnouncement'])->middleware('can:settings.manage')->name('settings.announce.toggle');
    Route::post('pengaturan/poli', [SettingController::class, 'storePolyclinic'])->middleware('can:settings.manage')->name('settings.polyclinics.store');
    Route::put('pengaturan/poli/{polyclinic}', [SettingController::class, 'updatePolyclinic'])->middleware('can:settings.manage')->name('settings.polyclinics.update');
    Route::delete('pengaturan/poli/{polyclinic}', [SettingController::class, 'destroyPolyclinic'])->middleware('can:settings.manage')->name('settings.polyclinics.destroy');
    Route::post('pengaturan/layanan', [SettingController::class, 'storeService'])->middleware('can:settings.manage')->name('settings.services.store');
    Route::put('pengaturan/layanan/{service}', [SettingController::class, 'updateService'])->middleware('can:settings.manage')->name('settings.services.update');
    Route::delete('pengaturan/layanan/{service}', [SettingController::class, 'destroyService'])->middleware('can:settings.manage')->name('settings.services.destroy');

    Route::post('pengaturan/dokter', [DoctorController::class, 'store'])->middleware('can:settings.manage')->name('settings.doctors.store');
    Route::put('pengaturan/dokter/{doctor}', [DoctorController::class, 'update'])->middleware('can:settings.manage')->name('settings.doctors.update');
    Route::delete('pengaturan/dokter/{doctor}', [DoctorController::class, 'destroy'])->middleware('can:settings.manage')->name('settings.doctors.destroy');

    // Pengguna, peran, integrasi, audit
    Route::resource('pengguna', UserController::class)->except(['show'])->parameters(['pengguna' => 'user'])->names([
        'index' => 'users.index',
        'create' => 'users.create',
        'store' => 'users.store',
        'edit' => 'users.edit',
        'update' => 'users.update',
        'destroy' => 'users.destroy',
    ])->middleware('can:users.view');
    Route::get('hak-akses', [RoleController::class, 'index'])->middleware('can:roles.manage')->name('roles.index');
    Route::put('hak-akses/{role}', [RoleController::class, 'update'])->middleware('can:roles.manage')->name('roles.update');

    Route::get('integrasi', [IntegrationController::class, 'index'])->middleware('can:integrations.view')->name('integrations.index');
    Route::get('integrasi/log', [IntegrationController::class, 'logs'])->middleware('can:integrations.view')->name('integrations.logs');
    Route::put('integrasi/{integration}', [IntegrationController::class, 'update'])->middleware('can:integrations.manage')->name('integrations.update');
    Route::post('integrasi/{integration}/toggle', [IntegrationController::class, 'toggle'])->middleware('can:integrations.manage')->name('integrations.toggle');
    Route::post('integrasi/{integration}/test', [IntegrationController::class, 'test'])->middleware('can:integrations.manage')->name('integrations.test');

    Route::get('audit', [AuditController::class, 'index'])->middleware('can:audit.view')->name('audit.index');
});

require __DIR__.'/auth.php';
require __DIR__.'/portal.php';
require __DIR__.'/letters.php';
require __DIR__.'/verification.php';
