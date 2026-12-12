<?php

use App\Http\Controllers\ControlScheduleController;
use App\Http\Controllers\LetterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    // Surat rujukan & surat keterangan (sakit/sehat) — cetakan PDF dari kunjungan/RME.
    Route::get('surat/rujukan/{visit}', [LetterController::class, 'referral'])
        ->middleware('can:medical-records.update')->name('letters.referral');
    Route::get('surat/keterangan/{visit}', [LetterController::class, 'certificate'])
        ->middleware('can:medical-records.update')->name('letters.certificate');

    // Daftar jadwal kontrol mendatang dari RME follow_up_date.
    Route::get('jadwal-kontrol', [ControlScheduleController::class, 'index'])
        ->middleware('can:medical-records.view')->name('control.index');
});
